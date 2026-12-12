<?php

namespace App\Modules\BienesPatrimoniales\Services;

use App\Modules\BienesPatrimoniales\Imports\BienesExcelImport;
use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Models\Ubicacion;
use App\Modules\BienesPatrimoniales\Support\CatalogosPatrimoniales;
use App\Modules\BienesPatrimoniales\Support\CodigoPatrimonialHelper;
use App\Modules\Shared\Services\AuditoriaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

final class ImportarBienesExcelService
{
    private const SESSION_KEY = 'bienes.importaciones';

    public function __construct(
        private readonly CatalogoUbicacionesService $catalogoUbicaciones,
        private readonly GuardarBienService $guardarBien,
    ) {}

    /**
     * Analiza un archivo Excel/CSV de bienes patrimoniales (14 columnas SBN/UGEL),
     * normalizando ambientes silenciosamente, detectando conflictos/duplicados dentro del
     * mismo archivo, agrupando ambientes desconocidos para emparejamiento y calculando
     * diferencias exactas campo por campo sobre bienes existentes.
     *
     * @return array<string, mixed>
     */
    public function previsualizar(UploadedFile $archivo, ?int $ubicacionDefectoId = null): array
    {
        $lector = new BienesExcelImport;
        Excel::import($lector, $archivo);

        $loteId = (string) Str::uuid();
        $resumen = $this->evaluarFilasCrudas(
            loteId: $loteId,
            nombreArchivo: $archivo->getClientOriginalName(),
            filaEncabezados: $lector->filaEncabezados(),
            filasCrudas: $lector->filas(),
            ubicacionDefectoId: $ubicacionDefectoId,
        );

        $this->guardarEnSesion($loteId, $resumen);

        return $resumen;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function obtenerPrevisualizacion(?string $loteId): ?array
    {
        if ($loteId === null || trim($loteId) === '') {
            return null;
        }

        $almacenados = session()->get(self::SESSION_KEY, []);

        return is_array($almacenados) && isset($almacenados[$loteId])
            ? $almacenados[$loteId]
            : null;
    }

    /**
     * Aplica las decisiones de la ventana emergente agrupada de emparejamiento de ambientes:
     *  - vincular: enlaza todas las filas con ese nombre a un ambiente existente (y recuerda el alias si se pidio)
     *  - crear: crea el ambiente nuevo en el catalogo institucional
     * Luego reevalua la previsualizacion del lote en sesion.
     *
     * @param  list<array<string, mixed>>  $decisiones
     * @return array<string, mixed>
     */
    public function resolverUbicacionesPendientes(string $loteId, array $decisiones): array
    {
        $lote = $this->obtenerPrevisualizacion($loteId);
        if ($lote === null) {
            throw ValidationException::withMessages([
                'lote_id' => 'La vista previa expiró o no existe. Vuelva a analizar el archivo Excel.',
            ]);
        }

        $pendientesPorClave = collect($lote['ubicaciones_pendientes_emparejar'] ?? [])->keyBy('clave')->all();
        $overridesUbicacion = is_array($lote['overrides_ubicacion'] ?? null) ? $lote['overrides_ubicacion'] : [];

        DB::transaction(function () use ($decisiones, $pendientesPorClave, &$overridesUbicacion) {
            foreach ($decisiones as $dec) {
                $clave = (string) ($dec['clave'] ?? '');
                if ($clave === '') {
                    continue;
                }

                $infoPendiente = $pendientesPorClave[$clave] ?? null;
                $textoOriginal = is_array($infoPendiente)
                    ? (string) ($infoPendiente['texto_original'] ?? '')
                    : '';

                $modo = (string) ($dec['modo'] ?? 'crear');

                if ($modo === 'vincular') {
                    $ubicacionId = isset($dec['ubicacion_id']) ? (int) $dec['ubicacion_id'] : 0;
                    $ubicacion = $ubicacionId > 0 ? Ubicacion::query()->find($ubicacionId) : null;
                    if ($ubicacion === null) {
                        throw ValidationException::withMessages([
                            'decisiones' => "Seleccione un ambiente válido para vincular «{$textoOriginal}».",
                        ]);
                    }

                    if (! empty($dec['guardar_alias']) && $textoOriginal !== '') {
                        $this->catalogoUbicaciones->agregarAlias($ubicacion, $textoOriginal);
                    }

                    $overridesUbicacion[$clave] = (int) $ubicacion->id;
                } else {
                    $nombreNuevo = trim((string) ($dec['nombre_nuevo'] ?? $textoOriginal));
                    if ($nombreNuevo === '') {
                        throw ValidationException::withMessages([
                            'decisiones' => 'Indique el nombre completo del nuevo ambiente a crear.',
                        ]);
                    }

                    $creada = $this->catalogoUbicaciones->resolverOCrearPorNombreOAlias($nombreNuevo);
                    if ($textoOriginal !== '' && $this->catalogoUbicaciones->normalizarClave($textoOriginal) !== $this->catalogoUbicaciones->normalizarClave($creada->nombre)) {
                        $this->catalogoUbicaciones->agregarAlias($creada, $textoOriginal);
                    }

                    $overridesUbicacion[$clave] = (int) $creada->id;
                }
            }
        });

        $nuevoResumen = $this->evaluarFilasCrudas(
            loteId: $loteId,
            nombreArchivo: (string) ($lote['nombre_archivo'] ?? 'importacion.xlsx'),
            filaEncabezados: (int) ($lote['fila_encabezados'] ?? 1),
            filasCrudas: is_array($lote['filas_crudas'] ?? null) ? $lote['filas_crudas'] : [],
            ubicacionDefectoId: isset($lote['ubicacion_defecto_id']) ? (int) $lote['ubicacion_defecto_id'] : null,
            overridesUbicacion: $overridesUbicacion,
        );

        $this->guardarEnSesion($loteId, $nuevoResumen);

        return $nuevoResumen;
    }

    /**
     * Confirma la importacion masiva anual: agrega bienes nuevos y actualiza existentes por
     * Codigo patrimonial + Correlativo sin eliminar registros ni generar duplicados.
     *
     * @return array{
     *   creados: int,
     *   actualizados: int,
     *   omitidos: int,
     *   ubicaciones_creadas: int,
     *   operativos_ids: list<int>,
     *   ubicacion_defecto_id: int|null
     * }
     */
    public function confirmar(string $loteId, bool $omitirErrores = false): array
    {
        $lote = $this->obtenerPrevisualizacion($loteId);

        if ($lote === null) {
            throw ValidationException::withMessages([
                'lote_id' => 'La vista previa expiró o no existe. Vuelva a analizar el archivo Excel.',
            ]);
        }

        if (($lote['total_filas'] ?? 0) === 0) {
            throw ValidationException::withMessages([
                'lote_id' => 'El archivo seleccionado no contiene filas con datos.',
            ]);
        }

        if (($lote['con_errores'] ?? 0) > 0 && ! $omitirErrores) {
            throw ValidationException::withMessages([
                'lote_id' => 'Existen filas con errores o conflictos. Corrija el Excel o marque la opción para importar únicamente las filas válidas.',
            ]);
        }

        if (($lote['validas'] ?? 0) === 0) {
            throw ValidationException::withMessages([
                'lote_id' => 'No hay filas válidas para importar.',
            ]);
        }

        $resultado = DB::transaction(function () use ($lote) {
            $creados = 0;
            $actualizados = 0;
            $omitidos = 0;
            $operativosIds = [];
            $ubicacionesAntes = Ubicacion::query()->count();

            foreach ($lote['filas'] as $fila) {
                if (! ($fila['valido'] ?? false)) {
                    $omitidos++;

                    continue;
                }

                $datos = $fila['datos'];
                $ubicacionId = $datos['ubicacion_id'] ?? null;

                if ($ubicacionId === null && ! empty($datos['ubicacion_nombre_pendiente'])) {
                    $ubicacion = $this->catalogoUbicaciones->resolverOCrearPorNombreOAlias(
                        (string) $datos['ubicacion_nombre_pendiente'],
                    );
                    $ubicacionId = (int) $ubicacion->id;
                }

                $datos['ubicacion_id'] = $ubicacionId;
                unset($datos['ubicacion_nombre_pendiente']);

                $existente = Bien::query()
                    ->where('codigo_patrimonial', $datos['codigo_patrimonial'])
                    ->where('correlativo', $datos['correlativo'])
                    ->first();

                if ($existente !== null) {
                    $bienProcesado = $this->guardarBien->actualizar($existente, $datos, 'importacion');
                    $actualizados++;
                } else {
                    $bienProcesado = $this->guardarBien->crear($datos, 'importacion');
                    $creados++;
                }

                if (! $bienProcesado->en_baja) {
                    $operativosIds[] = (int) $bienProcesado->id;
                }
            }

            $ubicacionesCreadas = max(0, Ubicacion::query()->count() - $ubicacionesAntes);

            AuditoriaService::registrar(
                accion: 'importar_bienes_excel',
                objeto: 'bienes',
                antes: null,
                despues: [
                    'archivo' => $lote['nombre_archivo'] ?? null,
                    'creados' => $creados,
                    'actualizados' => $actualizados,
                    'omitidos' => $omitidos,
                    'ubicaciones_creadas' => $ubicacionesCreadas,
                ],
            );

            return [
                'creados' => $creados,
                'actualizados' => $actualizados,
                'omitidos' => $omitidos,
                'ubicaciones_creadas' => $ubicacionesCreadas,
                'operativos_ids' => array_values(array_unique($operativosIds)),
                'ubicacion_defecto_id' => isset($lote['ubicacion_defecto_id']) ? (int) $lote['ubicacion_defecto_id'] : null,
            ];
        });

        $almacenados = session()->get(self::SESSION_KEY, []);
        if (is_array($almacenados)) {
            unset($almacenados[$loteId]);
            session()->put(self::SESSION_KEY, $almacenados);
        }

        return $resultado;
    }

    /**
     * @param  list<array{fila: int, valores: array<string, mixed>}>  $filasCrudas
     * @param  array<string, int>  $overridesUbicacion
     * @return array<string, mixed>
     */
    private function evaluarFilasCrudas(
        string $loteId,
        string $nombreArchivo,
        int $filaEncabezados,
        array $filasCrudas,
        ?int $ubicacionDefectoId = null,
        array $overridesUbicacion = [],
    ): array {
        $ubicacionDefecto = $ubicacionDefectoId !== null && $ubicacionDefectoId > 0
            ? Ubicacion::query()->whereKey($ubicacionDefectoId)->first(['id', 'nombre'])
            : null;

        $mapaUbicacionesNombre = Ubicacion::query()->pluck('nombre', 'id')->all();

        $bienesExistentes = Bien::query()
            ->with('ubicacion:id,nombre')
            ->get();

        $existentesPorPar = $bienesExistentes
            ->keyBy(fn (Bien $b) => "{$b->codigo_patrimonial}|{$b->correlativo}");

        $existentesPorMargesi = $bienesExistentes
            ->filter(fn (Bien $b) => $b->codigo_margesi !== null && trim($b->codigo_margesi) !== '')
            ->keyBy(fn (Bien $b) => mb_strtolower(trim((string) $b->codigo_margesi)));

        // Pasada 1: detectar colisiones/duplicados dentro del mismo archivo Excel
        // para marcar TODAS las filas repetidas como conflicto (sin sobrescribir una con otra).
        $aparicionesPar = [];
        $aparicionesMargesi = [];
        $preExtraidos = [];

        foreach ($filasCrudas as $idx => $entrada) {
            $numFila = (int) $entrada['fila'];
            $valores = $entrada['valores'];

            $patRaw = $this->extraerValor($valores, [
                'codigo_patrimonial', 'patrimonial', 'cod_patrimonial', 'codigo_sbn', 'sbn',
            ]);
            $corrRaw = $this->extraerValor($valores, [
                'correlativo', 'cus', 'nro_correlativo', 'cod_cus', 'codigo_cus',
            ]);
            $margesiRaw = $this->extraerValor($valores, [
                'codigo_margesi', 'margesi', 'cod_margesi', 'codigo_ugel',
            ]);
            $codigoCompuestoLegacy = $this->limpiarTexto($this->extraerValor($valores, [
                'codigo_unico', 'codigo', 'cod_unico', 'etiqueta', 'barcode',
            ]));

            [$patNorm, $corrNorm] = $this->extraerParPatrimonialCorrelativo($patRaw, $corrRaw, $codigoCompuestoLegacy);
            $margesiNorm = CodigoPatrimonialHelper::normalizarMargesi($margesiRaw);

            if ($patNorm !== null && preg_match('/^\d{8}$/', $patNorm) === 1 && $corrNorm !== null && preg_match('/^\d{4}$/', $corrNorm) === 1) {
                $clavePar = "{$patNorm}|{$corrNorm}";
                $aparicionesPar[$clavePar][] = $numFila;
            }

            if ($margesiNorm !== null) {
                $claveMargesi = mb_strtolower($margesiNorm);
                $aparicionesMargesi[$claveMargesi][] = $numFila;
            }

            $preExtraidos[$idx] = [
                'patrimonial' => $patNorm,
                'correlativo' => $corrNorm,
                'margesi' => $margesiNorm,
            ];
        }

        $nuevos = 0;
        $actualizaciones = 0;
        $validas = 0;
        $conErrores = 0;
        $ubicacionesResueltasPorAlias = 0;
        $ubicacionesPorDefecto = 0;
        $ubicacionesPendientesMap = [];
        $filasEvaluadas = [];

        foreach ($filasCrudas as $idx => $entrada) {
            $numFila = (int) $entrada['fila'];
            $valores = $entrada['valores'];
            $errores = [];
            $esConflictoDuplicado = false;

            $codigoPatrimonial = $preExtraidos[$idx]['patrimonial'];
            $correlativo = $preExtraidos[$idx]['correlativo'];
            $codigoMargesi = $preExtraidos[$idx]['margesi'];

            if ($codigoPatrimonial === null) {
                $errores[] = 'El Código patrimonial es obligatorio (8 dígitos numéricos).';
            } elseif (preg_match('/^\d{8}$/', $codigoPatrimonial) !== 1) {
                $errores[] = "Código patrimonial inválido ('{$codigoPatrimonial}'). Debe tener exactamente 8 dígitos numéricos.";
            }

            if ($correlativo === null) {
                $errores[] = 'El Correlativo es obligatorio (hasta 4 dígitos numéricos, ej. 0001).';
            } elseif (preg_match('/^\d{4}$/', $correlativo) !== 1) {
                $errores[] = "Correlativo inválido ('{$correlativo}'). Debe ser numérico de hasta 4 dígitos.";
            }

            if ($codigoMargesi !== null && mb_strlen($codigoMargesi) > 60) {
                $errores[] = 'El Código Margesí supera los 60 caracteres.';
            }

            /** @var Bien|null $coincidencia */
            $coincidencia = null;
            $codigoBarras12 = null;

            if (
                $codigoPatrimonial !== null && preg_match('/^\d{8}$/', $codigoPatrimonial) === 1
                && $correlativo !== null && preg_match('/^\d{4}$/', $correlativo) === 1
            ) {
                $codigoBarras12 = "{$codigoPatrimonial}{$correlativo}";
                $clavePar = "{$codigoPatrimonial}|{$correlativo}";
                $filasConMismoPar = $aparicionesPar[$clavePar] ?? [];

                if (count($filasConMismoPar) > 1) {
                    $esConflictoDuplicado = true;
                    $errores[] = 'Conflicto de duplicado en el Excel: Código patrimonial + Correlativo repetido en las filas '
                        .implode(', ', $filasConMismoPar).'.';
                }

                $coincidencia = $existentesPorPar->get($clavePar);
            }

            if ($codigoMargesi !== null) {
                $claveMargesi = mb_strtolower($codigoMargesi);
                $filasConMismoMargesi = $aparicionesMargesi[$claveMargesi] ?? [];

                if (count($filasConMismoMargesi) > 1) {
                    $esConflictoDuplicado = true;
                    $errores[] = "Conflicto de duplicado en el Excel: Código Margesí '{$codigoMargesi}' repetido en las filas "
                        .implode(', ', $filasConMismoMargesi).'.';
                }

                /** @var Bien|null $duenoMargesi */
                $duenoMargesi = $existentesPorMargesi->get($claveMargesi);
                if ($duenoMargesi !== null && ($coincidencia === null || (int) $duenoMargesi->id !== (int) $coincidencia->id)) {
                    $errores[] = "El Código Margesí '{$codigoMargesi}' ya pertenece a otro bien registrado ({$duenoMargesi->codigo_patrimonial}-{$duenoMargesi->correlativo}).";
                }
            }

            $descripcion = $this->limpiarTexto($this->extraerValor($valores, [
                'descripcion', 'denominacion', 'bien', 'nombre_bien', 'detalle',
            ]));
            if ($descripcion === null) {
                $errores[] = 'La Descripción del bien es obligatoria.';
            }

            $marca = $this->limpiarTexto($this->extraerValor($valores, ['marca']));
            $modelo = $this->limpiarTexto($this->extraerValor($valores, ['modelo']));
            $color = $this->limpiarTexto($this->extraerValor($valores, ['color']));
            $serie = $this->limpiarTexto($this->extraerValor($valores, ['serie', 'nro_serie', 'numero_serie']));

            $estadoRaw = $this->extraerValor($valores, ['estado', 'estado_conservacion', 'conservacion']);
            $estado = CatalogosPatrimoniales::normalizarEstado($estadoRaw);
            if ($estado === null) {
                $muestraEst = trim((string) ($estadoRaw ?? ''));
                $errores[] = $muestraEst === ''
                    ? 'El Estado es obligatorio (N, B, R, M, X o Y).'
                    : "Estado inválido ('{$muestraEst}'). Use una letra oficial: N, B, R, M, X o Y.";
                $estado = 'B';
            }

            $fechaRegistroRaw = $this->extraerValor($valores, [
                'fecha_registro', 'fecha_de_registro', 'fecha_entrada', 'fecha_reg', 'fecha_ingreso', 'fecha_alta', 'ingreso',
            ]);
            $fechaRegistro = CatalogosPatrimoniales::parsearFechaPatrimonial($fechaRegistroRaw);
            if ($fechaRegistro === false) {
                $errores[] = "Fecha de registro inválida ('".trim((string) $fechaRegistroRaw)."'). Use formato DD/MM/AAAA.";
                $fechaRegistro = null;
            }

            // Campo 11: Ubicacion (normalizacion silenciosa + agrupacion para ventana de emparejamiento)
            $ubicacionTexto = $this->limpiarTexto($this->extraerValor($valores, [
                'ubicacion', 'ambiente', 'aula', 'oficina', 'taller', 'area',
            ]));

            $ubicacionResuelta = null;
            $origenUbicacion = 'ninguna';
            $ubicacionNombrePendiente = null;

            if ($ubicacionTexto !== null) {
                $claveNormUbic = $this->catalogoUbicaciones->normalizarClave($ubicacionTexto);

                if (isset($overridesUbicacion[$claveNormUbic])) {
                    $ubicacionResuelta = Ubicacion::query()->find($overridesUbicacion[$claveNormUbic]);
                }

                if ($ubicacionResuelta === null) {
                    $ubicacionResuelta = $this->catalogoUbicaciones->buscarPorNombreOAlias($ubicacionTexto);
                }

                if ($ubicacionResuelta !== null) {
                    $origenUbicacion = 'existente';
                    $ubicacionesResueltasPorAlias++;
                } else {
                    $origenUbicacion = 'nueva';
                    $ubicacionNombrePendiente = $ubicacionTexto;

                    if (! isset($ubicacionesPendientesMap[$claveNormUbic])) {
                        $sugerencia = $this->catalogoUbicaciones->sugerirMejorCoincidencia($ubicacionTexto);
                        $ubicacionesPendientesMap[$claveNormUbic] = [
                            'clave' => $claveNormUbic,
                            'texto_original' => $ubicacionTexto,
                            'cantidad_filas' => 0,
                            'sugerencia_id' => $sugerencia['id'] ?? null,
                            'sugerencia_nombre' => $sugerencia['nombre'] ?? null,
                        ];
                    }
                    $ubicacionesPendientesMap[$claveNormUbic]['cantidad_filas']++;
                }
            } elseif ($ubicacionDefecto !== null) {
                $ubicacionResuelta = $ubicacionDefecto;
                $origenUbicacion = 'defecto';
                $ubicacionesPorDefecto++;
            } else {
                $errores[] = 'La Ubicación es obligatoria.';
            }

            // Campos 12, 13, 14: Bloque atomico de baja (DOC baja, Fecha de baja, Motivo de baja)
            $docBaja = $this->limpiarTexto($this->extraerValor($valores, [
                'doc_baja', 'documento_baja', 'resolucion_baja', 'nro_resolucion_baja',
            ]));
            $fechaBajaRaw = $this->extraerValor($valores, ['fecha_baja', 'fecha_de_baja']);
            $motivoBajaRaw = $this->extraerValor($valores, [
                'motivo_baja', 'motivo_de_baja', 'causal_baja', 'causal_de_baja',
            ]);

            $tieneDocBaja = $docBaja !== null;
            $tieneFechaBaja = $fechaBajaRaw !== null && trim((string) $fechaBajaRaw) !== '';
            $tieneMotivoBaja = $motivoBajaRaw !== null && trim((string) $motivoBajaRaw) !== '';

            $enBaja = false;
            $fechaBaja = null;
            $motivoBaja = null;

            $cantidadCamposBaja = ($tieneDocBaja ? 1 : 0) + ($tieneFechaBaja ? 1 : 0) + ($tieneMotivoBaja ? 1 : 0);

            if ($cantidadCamposBaja > 0) {
                if ($cantidadCamposBaja < 3) {
                    $errores[] = 'Baja incompleta: DOC baja, Fecha de baja y Motivo de baja deben llenarse los 3 juntos (o dejarse los 3 vacíos).';
                }

                $parsedFechaBaja = CatalogosPatrimoniales::parsearFechaPatrimonial($fechaBajaRaw);
                if ($tieneFechaBaja && $parsedFechaBaja === false) {
                    $errores[] = "Fecha de baja inválida ('".trim((string) $fechaBajaRaw)."'). Use formato DD/MM/AAAA (no se admiten textos como NO o REVISAR).";
                } elseif (is_string($parsedFechaBaja)) {
                    $fechaBaja = $parsedFechaBaja;
                }

                $parsedMotivo = CatalogosPatrimoniales::normalizarCausalBaja($motivoBajaRaw);
                if ($tieneMotivoBaja && $parsedMotivo === false) {
                    $errores[] = "Motivo de baja inválido ('".trim((string) $motivoBajaRaw)."'). Use una de las 16 letras oficiales SBN.";
                } elseif (is_string($parsedMotivo)) {
                    $motivoBaja = $parsedMotivo;
                }

                if ($cantidadCamposBaja === 3 && $docBaja !== null && $fechaBaja !== null && $motivoBaja !== null) {
                    $enBaja = true;
                }
            }

            $valido = $errores === [];
            $accion = $coincidencia !== null ? 'actualizar' : 'crear';
            $grupo = ! $valido ? 'error' : ($coincidencia !== null ? 'actualizar' : 'nuevo');

            $ubicacionEtiquetaDestino = $ubicacionResuelta?->nombre
                ?? ($ubicacionNombrePendiente !== null ? "{$ubicacionNombrePendiente} (por confirmar)" : '—');

            $cambiosDetectados = [];
            if ($coincidencia !== null && $valido) {
                $cambiosDetectados = $this->calcularDiferenciasActualizacion(
                    existente: $coincidencia,
                    nuevo: [
                        'codigo_margesi' => $codigoMargesi,
                        'descripcion' => $descripcion ?? '',
                        'marca' => $marca,
                        'modelo' => $modelo,
                        'color' => $color,
                        'serie' => $serie,
                        'estado' => $estado,
                        'fecha_registro' => $fechaRegistro,
                        'ubicacion_id' => $ubicacionResuelta?->id,
                        'ubicacion_nombre' => $ubicacionResuelta?->nombre ?? $ubicacionNombrePendiente,
                        'en_baja' => $enBaja,
                        'doc_baja' => $enBaja ? $docBaja : null,
                        'fecha_baja' => $enBaja ? $fechaBaja : null,
                        'motivo_baja' => $enBaja ? $motivoBaja : null,
                    ],
                    mapaUbicacionesNombre: $mapaUbicacionesNombre,
                );
            }

            if ($valido) {
                $validas++;
                if ($accion === 'crear') {
                    $nuevos++;
                } else {
                    $actualizaciones++;
                }
            } else {
                $conErrores++;
            }

            $fechaRegLegible = $fechaRegistro !== null
                ? implode('/', array_reverse(explode('-', $fechaRegistro)))
                : null;
            $fechaBajaLegible = $fechaBaja !== null
                ? implode('/', array_reverse(explode('-', $fechaBaja)))
                : null;

            $filasEvaluadas[] = [
                'fila' => $numFila,
                'accion' => $accion,
                'grupo' => $grupo,
                'es_conflicto' => $esConflictoDuplicado,
                'bien_existente_id' => $coincidencia?->id,
                'valido' => $valido,
                'errores' => $errores,
                'cambios_detectados' => $cambiosDetectados,
                'ubicacion_texto_original' => $ubicacionTexto,
                'ubicacion_resuelta_nombre' => $ubicacionEtiquetaDestino,
                'origen_ubicacion' => $origenUbicacion,
                'fecha_registro_legible' => $fechaRegLegible,
                'fecha_baja_legible' => $fechaBajaLegible,
                'datos' => [
                    'codigo_patrimonial' => $codigoPatrimonial ?? '',
                    'correlativo' => $correlativo ?? '',
                    'codigo_margesi' => $codigoMargesi,
                    'codigo_unico' => $codigoBarras12 ?? '',
                    'descripcion' => $descripcion ?? '',
                    'marca' => $marca,
                    'modelo' => $modelo,
                    'color' => $color,
                    'serie' => $serie,
                    'estado' => $estado,
                    'estado_etiqueta' => $estado,
                    'fecha_registro' => $fechaRegistro,
                    'ubicacion_id' => $ubicacionResuelta?->id,
                    'ubicacion_nombre_pendiente' => $ubicacionNombrePendiente,
                    'en_baja' => $enBaja,
                    'doc_baja' => $enBaja ? $docBaja : null,
                    'fecha_baja' => $enBaja ? $fechaBaja : null,
                    'motivo_baja' => $enBaja ? $motivoBaja : null,
                    'motivo_baja_etiqueta' => $enBaja ? CatalogosPatrimoniales::etiquetaCausalBaja($motivoBaja) : null,
                ],
            ];
        }

        $ubicacionesPendientes = array_values($ubicacionesPendientesMap);
        $ubicacionesNuevasNombres = array_values(array_map(
            fn (array $item) => (string) $item['texto_original'],
            $ubicacionesPendientes,
        ));

        return [
            'lote_id' => $loteId,
            'nombre_archivo' => $nombreArchivo,
            'fila_encabezados' => $filaEncabezados,
            'ubicacion_defecto_id' => $ubicacionDefecto?->id,
            'ubicacion_defecto_nombre' => $ubicacionDefecto?->nombre,
            'generado_en' => now()->toIso8601String(),
            'total_filas' => count($filasEvaluadas),
            'validas' => $validas,
            'con_errores' => $conErrores,
            'nuevos' => $nuevos,
            'actualizaciones' => $actualizaciones,
            'ubicaciones_por_alias' => $ubicacionesResueltasPorAlias,
            'ubicaciones_por_defecto' => $ubicacionesPorDefecto,
            'ubicaciones_nuevas' => $ubicacionesNuevasNombres,
            'ubicaciones_pendientes_emparejar' => $ubicacionesPendientes,
            'overrides_ubicacion' => $overridesUbicacion,
            'filas' => $filasEvaluadas,
            'filas_crudas' => $filasCrudas,
        ];
    }

    /**
     * @param  array<string, mixed>  $nuevo
     * @param  array<int, string>  $mapaUbicacionesNombre
     * @return list<array{campo: string, antes: string, despues: string}>
     */
    private function calcularDiferenciasActualizacion(Bien $existente, array $nuevo, array $mapaUbicacionesNombre): array
    {
        $cambios = [];

        $compararTexto = function (string $etiqueta, ?string $antesVal, ?string $despuesVal) use (&$cambios): void {
            $a = trim((string) ($antesVal ?? ''));
            $d = trim((string) ($despuesVal ?? ''));
            if ($a !== $d) {
                $cambios[] = [
                    'campo' => $etiqueta,
                    'antes' => $a !== '' ? $a : '—',
                    'despues' => $d !== '' ? $d : '—',
                ];
            }
        };

        $compararTexto('Código Margesí', $existente->codigo_margesi, $nuevo['codigo_margesi'] ?? null);
        $compararTexto('Descripción', $existente->descripcion, $nuevo['descripcion'] ?? null);
        $compararTexto('Marca', $existente->marca, $nuevo['marca'] ?? null);
        $compararTexto('Modelo', $existente->modelo, $nuevo['modelo'] ?? null);
        $compararTexto('Color', $existente->color, $nuevo['color'] ?? null);
        $compararTexto('Serie', $existente->serie, $nuevo['serie'] ?? null);

        if ($existente->estado !== ($nuevo['estado'] ?? $existente->estado)) {
            $cambios[] = [
                'campo' => 'Estado',
                'antes' => (string) $existente->estado,
                'despues' => (string) $nuevo['estado'],
            ];
        }

        $fechaRegAntes = $existente->fecha_registro?->format('Y-m-d');
        $fechaRegDespues = $nuevo['fecha_registro'] ?? null;
        if ($fechaRegAntes !== $fechaRegDespues) {
            $cambios[] = [
                'campo' => 'Fecha de registro',
                'antes' => $existente->fecha_registro?->format('d/m/Y') ?? '—',
                'despues' => is_string($fechaRegDespues) ? implode('/', array_reverse(explode('-', $fechaRegDespues))) : '—',
            ];
        }

        $ubicAntesNombre = $existente->ubicacion?->nombre ?? ($mapaUbicacionesNombre[$existente->ubicacion_id] ?? '—');
        $ubicDespuesId = $nuevo['ubicacion_id'] ?? null;
        $ubicDespuesNombre = $ubicDespuesId !== null
            ? ($mapaUbicacionesNombre[(int) $ubicDespuesId] ?? (string) ($nuevo['ubicacion_nombre'] ?? '—'))
            : (string) ($nuevo['ubicacion_nombre'] ?? '—');

        if (($ubicDespuesId !== null && (int) $ubicDespuesId !== (int) $existente->ubicacion_id) || ($ubicDespuesId === null && $ubicAntesNombre !== $ubicDespuesNombre)) {
            $cambios[] = [
                'campo' => 'Ubicación',
                'antes' => $ubicAntesNombre,
                'despues' => $ubicDespuesNombre,
            ];
        }

        $bajaAntesResumen = $existente->en_baja
            ? sprintf('%s · %s · %s', $existente->doc_baja, $existente->fecha_baja?->format('d/m/Y'), $existente->motivo_baja)
            : 'Activo';

        $bajaDespuesResumen = ! empty($nuevo['en_baja'])
            ? sprintf(
                '%s · %s · %s',
                $nuevo['doc_baja'],
                is_string($nuevo['fecha_baja'] ?? null) ? implode('/', array_reverse(explode('-', $nuevo['fecha_baja']))) : '—',
                $nuevo['motivo_baja'],
            )
            : 'Activo';

        if ($bajaAntesResumen !== $bajaDespuesResumen) {
            $cambios[] = [
                'campo' => 'Condición de baja',
                'antes' => $bajaAntesResumen,
                'despues' => $bajaDespuesResumen,
            ];
        }

        return $cambios;
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function extraerParPatrimonialCorrelativo(
        mixed $patRaw,
        mixed $corrRaw,
        ?string $codigoCompuestoLegacy,
    ): array {
        $pat = CodigoPatrimonialHelper::normalizarCodigoPatrimonial($patRaw);
        $corr = CodigoPatrimonialHelper::normalizarCorrelativo($corrRaw);

        if (($pat === null || $corr === null) && $codigoCompuestoLegacy !== null) {
            $partes = CodigoPatrimonialHelper::extraerPartesSbn($codigoCompuestoLegacy);
            if ($partes !== null) {
                $pat ??= $partes['codigo_patrimonial'];
                $corr ??= $partes['correlativo'];
            } elseif ($pat !== null && $corr === null && preg_match('/^\d{1,4}$/', $codigoCompuestoLegacy) === 1) {
                $corr = CodigoPatrimonialHelper::normalizarCorrelativo($codigoCompuestoLegacy);
            }
        }

        return [$pat, $corr];
    }

    /**
     * @param  array<string, mixed>  $resumen
     */
    private function guardarEnSesion(string $loteId, array $resumen): void
    {
        $almacenados = session()->get(self::SESSION_KEY, []);
        if (! is_array($almacenados)) {
            $almacenados = [];
        }
        $almacenados[$loteId] = $resumen;
        if (count($almacenados) > 3) {
            $almacenados = array_slice($almacenados, -3, 3, true);
        }
        session()->put(self::SESSION_KEY, $almacenados);
    }

    /**
     * @param  array<string, mixed>  $valores
     * @param  list<string>  $clavesCandidatas
     */
    private function extraerValor(array $valores, array $clavesCandidatas): mixed
    {
        foreach ($clavesCandidatas as $clave) {
            if (array_key_exists($clave, $valores) && $valores[$clave] !== null && trim((string) $valores[$clave]) !== '') {
                return $valores[$clave];
            }
        }

        return null;
    }

    private function limpiarTexto(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        $limpio = trim((string) $valor);

        return $limpio === '' ? null : $limpio;
    }
}
