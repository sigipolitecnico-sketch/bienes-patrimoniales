<?php

namespace App\Modules\BienesPatrimoniales\Services;

use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Support\CatalogosPatrimoniales;
use App\Modules\BienesPatrimoniales\Support\CodigoPatrimonialHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class GuardarBienService
{
    public function __construct(
        private readonly HistorialBienService $historialBien,
    ) {}

    /**
     * Registra un nuevo bien cumpliendo estrictamente los 14 campos oficiales SBN/UGEL.
     * Estado y Baja son independientes; la baja solo existe cuando se llenan sus 3 campos en bloque.
     *
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos, string $accionHistorial = 'creacion'): Bien
    {
        return DB::transaction(function () use ($datos, $accionHistorial) {
            $codigoPatrimonial = CodigoPatrimonialHelper::normalizarCodigoPatrimonial($datos['codigo_patrimonial'] ?? null);
            $correlativo = CodigoPatrimonialHelper::normalizarCorrelativo($datos['correlativo'] ?? null);

            if ($codigoPatrimonial === null || preg_match('/^\d{8}$/', $codigoPatrimonial) !== 1) {
                throw ValidationException::withMessages([
                    'codigo_patrimonial' => 'El código patrimonial es obligatorio y debe tener exactamente 8 dígitos numéricos.',
                ]);
            }

            if ($correlativo === null || preg_match('/^\d{4}$/', $correlativo) !== 1) {
                throw ValidationException::withMessages([
                    'correlativo' => 'El correlativo es obligatorio y debe ser un número de hasta 4 dígitos (ej. 0001).',
                ]);
            }

            $codigoBarras12 = CodigoPatrimonialHelper::componerCodigoBarras($codigoPatrimonial, $correlativo) ?? "{$codigoPatrimonial}{$correlativo}";
            $codigoMargesi = CodigoPatrimonialHelper::normalizarMargesi($datos['codigo_margesi'] ?? null);

            $estado = CatalogosPatrimoniales::normalizarEstado($datos['estado'] ?? 'B');
            if ($estado === null) {
                throw ValidationException::withMessages([
                    'estado' => 'Seleccione un estado válido del catálogo (N, B, R, M, X, Y).',
                ]);
            }

            $fechaRegistroRaw = $datos['fecha_registro'] ?? $datos['fecha_entrada'] ?? null;
            $fechaRegistro = CatalogosPatrimoniales::parsearFechaPatrimonial($fechaRegistroRaw);
            if ($fechaRegistro === false) {
                throw ValidationException::withMessages([
                    'fecha_registro' => 'La fecha de registro no tiene un formato válido (use DD/MM/AAAA).',
                ]);
            }

            $ubicacionId = isset($datos['ubicacion_id']) && $datos['ubicacion_id'] !== ''
                ? (int) $datos['ubicacion_id']
                : 0;
            if ($ubicacionId <= 0) {
                throw ValidationException::withMessages([
                    'ubicacion_id' => 'Seleccione una ubicación válida del catálogo de Ambientes.',
                ]);
            }

            [$enBaja, $docBaja, $fechaBaja, $motivoBaja] = $this->resolverBloqueBaja(
                docBajaRaw: $datos['doc_baja'] ?? null,
                fechaBajaRaw: $datos['fecha_baja'] ?? null,
                motivoBajaRaw: $datos['motivo_baja'] ?? null,
            );

            $bien = Bien::create([
                'codigo_patrimonial' => $codigoPatrimonial,
                'correlativo' => $correlativo,
                'codigo_margesi' => $codigoMargesi,
                'codigo_unico' => $codigoBarras12,
                'descripcion' => trim((string) $datos['descripcion']),
                'marca' => $this->limpiarTexto($datos['marca'] ?? null),
                'modelo' => $this->limpiarTexto($datos['modelo'] ?? null),
                'color' => $this->limpiarTexto($datos['color'] ?? null),
                'serie' => $this->limpiarTexto($datos['serie'] ?? null),
                'estado' => $estado,
                'fecha_registro' => $fechaRegistro,
                'ubicacion_id' => $ubicacionId,
                'en_baja' => $enBaja,
                'doc_baja' => $docBaja,
                'fecha_baja' => $fechaBaja,
                'motivo_baja' => $motivoBaja,
            ]);

            $notaHistorial = $this->limpiarTexto($datos['motivo'] ?? null)
                ?? ($enBaja ? "Baja registrada: {$docBaja} (".CatalogosPatrimoniales::etiquetaCausalBaja($motivoBaja).')' : null);

            $this->historialBien->registrar(
                bien: $bien,
                accion: $accionHistorial,
                antes: null,
                despues: $this->historialBien->instantanea($bien),
                motivo: $notaHistorial,
            );

            return $bien;
        });
    }

    /**
     * Actualiza ficha, estado, ubicacion o bloque de baja de un bien existente.
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Bien $bien, array $datos, ?string $accionForzada = null): Bien
    {
        return DB::transaction(function () use ($bien, $datos, $accionForzada) {
            $antes = $this->historialBien->instantanea($bien);

            $codigoPatrimonial = array_key_exists('codigo_patrimonial', $datos)
                ? CodigoPatrimonialHelper::normalizarCodigoPatrimonial($datos['codigo_patrimonial'])
                : $bien->codigo_patrimonial;

            $correlativo = array_key_exists('correlativo', $datos)
                ? CodigoPatrimonialHelper::normalizarCorrelativo($datos['correlativo'])
                : $bien->correlativo;

            if ($codigoPatrimonial === null || preg_match('/^\d{8}$/', $codigoPatrimonial) !== 1) {
                throw ValidationException::withMessages([
                    'codigo_patrimonial' => 'El código patrimonial es obligatorio y debe tener exactamente 8 dígitos numéricos.',
                ]);
            }

            if ($correlativo === null || preg_match('/^\d{4}$/', $correlativo) !== 1) {
                throw ValidationException::withMessages([
                    'correlativo' => 'El correlativo es obligatorio y debe ser un número de hasta 4 dígitos (ej. 0001).',
                ]);
            }

            $codigoBarras12 = CodigoPatrimonialHelper::componerCodigoBarras($codigoPatrimonial, $correlativo) ?? "{$codigoPatrimonial}{$correlativo}";

            $codigoMargesi = array_key_exists('codigo_margesi', $datos)
                ? CodigoPatrimonialHelper::normalizarMargesi($datos['codigo_margesi'])
                : $bien->codigo_margesi;

            $estadoFinal = $bien->estado;
            if (array_key_exists('estado', $datos)) {
                $normEstado = CatalogosPatrimoniales::normalizarEstado($datos['estado']);
                if ($normEstado === null) {
                    throw ValidationException::withMessages([
                        'estado' => 'Seleccione un estado válido del catálogo (N, B, R, M, X, Y).',
                    ]);
                }
                $estadoFinal = $normEstado;
            }

            $fechaRegistro = $bien->fecha_registro?->format('Y-m-d');
            if (array_key_exists('fecha_registro', $datos) || array_key_exists('fecha_entrada', $datos)) {
                $rawReg = array_key_exists('fecha_registro', $datos) ? $datos['fecha_registro'] : $datos['fecha_entrada'];
                $parsedReg = CatalogosPatrimoniales::parsearFechaPatrimonial($rawReg);
                if ($parsedReg === false) {
                    throw ValidationException::withMessages([
                        'fecha_registro' => 'La fecha de registro no tiene un formato válido (use DD/MM/AAAA).',
                    ]);
                }
                $fechaRegistro = $parsedReg;
            }

            $ubicacionId = array_key_exists('ubicacion_id', $datos)
                ? ($datos['ubicacion_id'] !== null && $datos['ubicacion_id'] !== '' ? (int) $datos['ubicacion_id'] : 0)
                : (int) $bien->ubicacion_id;

            if ($ubicacionId <= 0) {
                throw ValidationException::withMessages([
                    'ubicacion_id' => 'Seleccione una ubicación válida del catálogo de Ambientes.',
                ]);
            }

            $enviaBloqueBaja = array_key_exists('doc_baja', $datos)
                || array_key_exists('fecha_baja', $datos)
                || array_key_exists('motivo_baja', $datos);

            if ($enviaBloqueBaja) {
                [$enBaja, $docBaja, $fechaBaja, $motivoBaja] = $this->resolverBloqueBaja(
                    docBajaRaw: array_key_exists('doc_baja', $datos) ? $datos['doc_baja'] : $bien->doc_baja,
                    fechaBajaRaw: array_key_exists('fecha_baja', $datos) ? $datos['fecha_baja'] : $bien->fecha_baja?->format('Y-m-d'),
                    motivoBajaRaw: array_key_exists('motivo_baja', $datos) ? $datos['motivo_baja'] : $bien->motivo_baja,
                );
            } else {
                $enBaja = (bool) $bien->en_baja;
                $docBaja = $bien->doc_baja;
                $fechaBaja = $bien->fecha_baja?->format('Y-m-d');
                $motivoBaja = $bien->motivo_baja;
            }

            $atributos = [
                'codigo_patrimonial' => $codigoPatrimonial,
                'correlativo' => $correlativo,
                'codigo_margesi' => $codigoMargesi,
                'codigo_unico' => $codigoBarras12,
                'descripcion' => array_key_exists('descripcion', $datos)
                    ? trim((string) $datos['descripcion'])
                    : $bien->descripcion,
                'marca' => array_key_exists('marca', $datos)
                    ? $this->limpiarTexto($datos['marca'])
                    : $bien->marca,
                'modelo' => array_key_exists('modelo', $datos)
                    ? $this->limpiarTexto($datos['modelo'])
                    : $bien->modelo,
                'color' => array_key_exists('color', $datos)
                    ? $this->limpiarTexto($datos['color'])
                    : $bien->color,
                'serie' => array_key_exists('serie', $datos)
                    ? $this->limpiarTexto($datos['serie'])
                    : $bien->serie,
                'estado' => $estadoFinal,
                'fecha_registro' => $fechaRegistro,
                'ubicacion_id' => $ubicacionId,
                'en_baja' => $enBaja,
                'doc_baja' => $docBaja,
                'fecha_baja' => $fechaBaja,
                'motivo_baja' => $motivoBaja,
            ];

            $bien->update($atributos);
            $bien->refresh();

            $despues = $this->historialBien->instantanea($bien);
            $diferencias = [];
            foreach ($despues as $campo => $valorNuevo) {
                if (($antes[$campo] ?? null) !== $valorNuevo) {
                    $diferencias[$campo] = $valorNuevo;
                }
            }

            if ($diferencias !== [] || $accionForzada === 'importacion') {
                $accion = $accionForzada ?? $this->determinarAccion($antes, $despues, array_keys($diferencias));

                $notaHistorial = $this->limpiarTexto($datos['motivo'] ?? null);
                if ($notaHistorial === null && $accion === 'baja' && $docBaja !== null) {
                    $notaHistorial = "Baja por resolución {$docBaja} (".CatalogosPatrimoniales::etiquetaCausalBaja($motivoBaja).')';
                }

                $this->historialBien->registrar(
                    bien: $bien,
                    accion: $accion,
                    antes: $antes,
                    despues: $despues,
                    motivo: $notaHistorial,
                );
            }

            return $bien;
        });
    }

    /**
     * Valida la regla de bloque de baja: o los 3 campos (DOC baja, Fecha de baja y Motivo de baja)
     * estan completos y validos, o los 3 estan vacios (bien activo).
     *
     * @return array{0: bool, 1: ?string, 2: ?string, 3: ?string}
     */
    public function resolverBloqueBaja(
        mixed $docBajaRaw,
        mixed $fechaBajaRaw,
        mixed $motivoBajaRaw,
    ): array {
        $docBaja = $this->limpiarTexto($docBajaRaw);
        $tieneFechaInput = $fechaBajaRaw !== null && trim((string) $fechaBajaRaw) !== '';
        $tieneMotivoInput = $motivoBajaRaw !== null && trim((string) $motivoBajaRaw) !== '';

        if ($docBaja === null && ! $tieneFechaInput && ! $tieneMotivoInput) {
            return [false, null, null, null];
        }

        $errores = [];

        if ($docBaja === null) {
            $errores['doc_baja'] = 'El número de resolución (DOC baja) es obligatorio cuando se registra una baja.';
        }

        $fechaBaja = CatalogosPatrimoniales::parsearFechaPatrimonial($fechaBajaRaw);
        if ($fechaBaja === null) {
            $errores['fecha_baja'] = 'La fecha de baja es obligatoria en el bloque de baja (formato DD/MM/AAAA).';
        } elseif ($fechaBaja === false) {
            $errores['fecha_baja'] = 'La fecha de baja no es válida (use formato DD/MM/AAAA; no se admiten textos como NO o REVISAR).';
        }

        $motivoBaja = CatalogosPatrimoniales::normalizarCausalBaja($motivoBajaRaw);
        if ($motivoBaja === null) {
            $errores['motivo_baja'] = 'El motivo de baja es obligatorio en el bloque de baja.';
        } elseif ($motivoBaja === false) {
            $errores['motivo_baja'] = 'Seleccione una de las 16 causales oficiales SBN para el motivo de baja.';
        }

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }

        return [true, $docBaja, (string) $fechaBaja, (string) $motivoBaja];
    }

    /**
     * @param  array<string, mixed>  $antes
     * @param  array<string, mixed>  $despues
     * @param  list<string>  $camposCambiados
     */
    private function determinarAccion(array $antes, array $despues, array $camposCambiados): string
    {
        if (! $antes['en_baja'] && $despues['en_baja']) {
            return 'baja';
        }

        if ($antes['en_baja'] && ! $despues['en_baja']) {
            return 'reactivacion';
        }

        if ($camposCambiados === ['ubicacion_id']) {
            return 'cambio_ubicacion';
        }

        if ($camposCambiados === ['estado']) {
            return 'cambio_estado';
        }

        return 'edicion';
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
