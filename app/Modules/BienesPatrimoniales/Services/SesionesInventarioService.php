<?php

namespace App\Modules\BienesPatrimoniales\Services;

use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Models\SesionInventario;
use App\Modules\BienesPatrimoniales\Models\SesionInventarioItem;
use App\Modules\BienesPatrimoniales\Models\Ubicacion;
use App\Modules\BienesPatrimoniales\Support\CodigoPatrimonialHelper;
use App\Modules\Shared\Services\AuditoriaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SesionesInventarioService
{
    /**
     * Lista las tomas de inventario (acumulativas, sin año) con métricas resumidas.
     *
     * @return list<array<string, mixed>>
     */
    public function listar(?string $estado = null, ?string $buscar = null): array
    {
        $query = SesionInventario::query()
            ->with('ubicacion:id,nombre')
            ->withCount([
                'items as total_items_registrados',
                'items as encontrados_count' => fn ($q) => $q->where('resultado', 'encontrado'),
                'items as faltantes_count' => fn ($q) => $q->where('resultado', 'faltante'),
                'items as desubicados_count' => fn ($q) => $q->where('resultado', 'desubicado'),
                'items as no_registrados_count' => fn ($q) => $q->where('resultado', 'no_registrado'),
            ])
            ->orderByDesc('iniciada_en')
            ->orderByDesc('id');

        if ($estado !== null && in_array($estado, ['abierta', 'cerrada'], true)) {
            $query->where('estado', $estado);
        }

        if ($buscar !== null && trim($buscar) !== '') {
            $limpio = trim($buscar);
            $escapado = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($limpio));
            $patron = '%'.$escapado.'%';
            $coincideGeneral = str_contains('inventario general toda la institucion', mb_strtolower($limpio));

            $query->where(function ($sub) use ($patron, $coincideGeneral) {
                $sub->whereRaw('LOWER(nombre) LIKE ?', [$patron])
                    ->orWhereHas('ubicacion', fn ($uq) => $uq->whereRaw('LOWER(nombre) LIKE ?', [$patron]));

                if ($coincideGeneral) {
                    $sub->orWhereNull('ubicacion_id');
                }
            });
        }

        $sesiones = $query->get();

        return $sesiones->map(function (SesionInventario $s) {
            return [
                'id' => (int) $s->id,
                'ubicacion_id' => $s->ubicacion_id !== null ? (int) $s->ubicacion_id : null,
                'ubicacion_nombre' => $s->ubicacion?->nombre ?? 'Inventario General (Toda la institución)',
                'tipo_etiqueta' => 'Toma de inventario',
                'nombre' => (string) $s->nombre,
                'estado' => (string) $s->estado,
                'iniciada_en' => $s->iniciada_en?->format('d/m/Y H:i'),
                'cerrada_en' => $s->cerrada_en?->format('d/m/Y H:i'),
                'observacion' => $s->observacion,
                'encontrados_count' => (int) ($s->encontrados_count ?? 0),
                'faltantes_count' => (int) ($s->faltantes_count ?? 0),
                'desubicados_count' => (int) ($s->desubicados_count ?? 0),
                'no_registrados_count' => (int) ($s->no_registrados_count ?? 0),
            ];
        })->values()->all();
    }

    /**
     * Abre una nueva toma de inventario (no depende de ningún año).
     *
     * @param  array<string, mixed>  $datos
     */
    public function abrir(array $datos): SesionInventario
    {
        $ubicacionId = isset($datos['ubicacion_id']) && $datos['ubicacion_id'] !== ''
            ? (int) $datos['ubicacion_id']
            : null;

        if ($ubicacionId !== null && ! Ubicacion::query()->whereKey($ubicacionId)->exists()) {
            throw ValidationException::withMessages([
                'ubicacion_id' => 'La ubicación seleccionada no existe.',
            ]);
        }

        $observacion = isset($datos['observacion']) && trim((string) $datos['observacion']) !== ''
            ? trim((string) $datos['observacion'])
            : null;

        return SesionInventario::create([
            'ubicacion_id' => $ubicacionId,
            'nombre' => trim((string) $datos['nombre']),
            'estado' => 'abierta',
            'iniciada_en' => now(),
            'observacion' => $observacion,
        ]);
    }

    /**
     * Registra un codigo escaneado en vivo dentro de una sesion abierta y clasifica su resultado:
     *  - encontrado: existe y pertenece al alcance de la sesion.
     *  - desubicado: existe pero pertenece a otra ubicacion distinta de la sesion.
     *  - no_registrado: codigo inexistente en el catalogo de bienes (bien_id = null).
     */
    public function registrarEscaneo(SesionInventario $sesion, string $codigoCrudo): SesionInventarioItem
    {
        if ($sesion->estado !== 'abierta') {
            throw ValidationException::withMessages([
                'codigo' => 'Esta sesión ya se encuentra cerrada y congelada; no admite nuevos escaneos.',
            ]);
        }

        $codigo = mb_substr(trim($codigoCrudo), 0, 60);
        if ($codigo === '') {
            throw ValidationException::withMessages([
                'codigo' => 'Ingrese o escanee un código válido.',
            ]);
        }

        return DB::transaction(function () use ($sesion, $codigo) {
            $bien = $this->buscarBienToleranteHid($codigo);
            $codigoNormalizado = str_replace(["'", '´', '`', '?'], '-', $codigo);

            if ($bien === null) {
                $existenteNoReg = SesionInventarioItem::query()
                    ->where('sesion_id', $sesion->id)
                    ->whereIn(DB::raw('LOWER(codigo_leido)'), array_unique([
                        mb_strtolower($codigo),
                        mb_strtolower($codigoNormalizado),
                    ]))
                    ->first();

                if ($existenteNoReg !== null) {
                    $existenteNoReg->update([
                        'escaneado_en' => now(),
                    ]);

                    return $existenteNoReg->refresh();
                }

                return SesionInventarioItem::create([
                    'sesion_id' => $sesion->id,
                    'bien_id' => null,
                    'codigo_leido' => $codigo,
                    'resultado' => 'no_registrado',
                    'ubicacion_esperada_id' => null,
                    'estado_bien' => null,
                    'en_baja' => null,
                    'escaneado_en' => now(),
                ]);
            }

            $resultado = $this->clasificarBienEscaneado($sesion, $bien);
            $codigoCanonico = $bien->codigo_unico;

            $itemExistente = SesionInventarioItem::query()
                ->where('sesion_id', $sesion->id)
                ->where(function ($q) use ($bien, $codigoCanonico) {
                    $q->where('bien_id', $bien->id)
                        ->orWhereRaw('LOWER(codigo_leido) = ?', [mb_strtolower($codigoCanonico)]);
                })
                ->first();

            $atributos = [
                'bien_id' => $bien->id,
                'codigo_leido' => $codigoCanonico,
                'resultado' => $resultado,
                'ubicacion_esperada_id' => $bien->ubicacion_id,
                'estado_bien' => $bien->estado,
                'en_baja' => (bool) $bien->en_baja,
                'escaneado_en' => now(),
            ];

            if ($itemExistente !== null) {
                $itemExistente->update($atributos);

                return $itemExistente->refresh();
            }

            return SesionInventarioItem::create(array_merge(['sesion_id' => $sesion->id], $atributos));
        });
    }

    /**
     * Cierra la sesion congelando los bienes faltantes en sesion_inventario_items
     * con la foto exacta de su estado y ubicacion al momento del cierre.
     */
    public function cerrar(SesionInventario $sesion, ?string $observacion = null): SesionInventario
    {
        if ($sesion->estado === 'cerrada') {
            throw ValidationException::withMessages([
                'sesion' => 'La sesión de inventario ya fue cerrada anteriormente.',
            ]);
        }

        return DB::transaction(function () use ($sesion, $observacion) {
            $idsEscaneados = SesionInventarioItem::query()
                ->where('sesion_id', $sesion->id)
                ->whereNotNull('bien_id')
                ->pluck('bien_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $faltantes = $this->consultarBienesEsperados($sesion->ubicacion_id)
                ->when($idsEscaneados !== [], fn ($q) => $q->whereNotIn('id', $idsEscaneados))
                ->orderBy('codigo_unico')
                ->get();

            foreach ($faltantes as $bienFaltante) {
                // Evitar colision si por alguna razon existia un codigo_leido previo igual
                $yaExiste = SesionInventarioItem::query()
                    ->where('sesion_id', $sesion->id)
                    ->where('codigo_leido', $bienFaltante->codigo_unico)
                    ->exists();

                if (! $yaExiste) {
                    SesionInventarioItem::create([
                        'sesion_id' => $sesion->id,
                        'bien_id' => $bienFaltante->id,
                        'codigo_leido' => $bienFaltante->codigo_unico,
                        'resultado' => 'faltante',
                        'ubicacion_esperada_id' => $bienFaltante->ubicacion_id,
                        'estado_bien' => $bienFaltante->estado,
                        'en_baja' => (bool) $bienFaltante->en_baja,
                        'escaneado_en' => null,
                    ]);
                }
            }

            $obsFinal = $observacion !== null && trim($observacion) !== ''
                ? trim($observacion)
                : $sesion->observacion;

            $sesion->update([
                'estado' => 'cerrada',
                'cerrada_en' => now(),
                'observacion' => $obsFinal,
            ]);
            $sesion->refresh();

            AuditoriaService::registrar(
                accion: 'cerrar_sesion_inventario',
                objeto: $sesion,
                antes: ['estado' => 'abierta'],
                despues: [
                    'estado' => 'cerrada',
                    'faltantes_congelados' => $faltantes->count(),
                ],
            );

            return $sesion;
        });
    }

    /**
     * Construye la fotografia completa (en vivo si esta abierta, o congelada si esta cerrada)
     * para mostrar en pantalla y para exportar en PDF y Excel.
     *
     * @return array<string, mixed>
     */
    public function obtenerDetalleCompleto(SesionInventario $sesion): array
    {
        $sesion->loadMissing('ubicacion:id,nombre');

        $itemsGuardados = SesionInventarioItem::query()
            ->with(['bien:id,codigo_unico,codigo_patrimonial,descripcion,marca,modelo,serie,estado,en_baja,ubicacion_id', 'ubicacionEsperada:id,nombre'])
            ->where('sesion_id', $sesion->id)
            ->orderByDesc('escaneado_en')
            ->orderBy('codigo_leido')
            ->get();

        $filas = $itemsGuardados->map(fn (SesionInventarioItem $item) => [
            'id' => (int) $item->id,
            'bien_id' => $item->bien_id !== null ? (int) $item->bien_id : null,
            'codigo_leido' => (string) $item->codigo_leido,
            'codigo_patrimonial' => $item->bien?->codigo_patrimonial,
            'descripcion' => $item->bien?->descripcion ?? 'Código no registrado en el catálogo institucional',
            'marca' => $item->bien?->marca,
            'modelo' => $item->bien?->modelo,
            'serie' => $item->bien?->serie,
            'resultado' => (string) $item->resultado,
            'ubicacion_esperada_id' => $item->ubicacion_esperada_id !== null ? (int) $item->ubicacion_esperada_id : null,
            'ubicacion_esperada_nombre' => $item->ubicacionEsperada?->nombre,
            'estado_bien' => $item->estado_bien,
            'en_baja' => $item->en_baja !== null ? (bool) $item->en_baja : false,
            'escaneado_en' => $item->escaneado_en?->format('d/m/Y H:i:s'),
        ])->values()->all();

        // Mientras la sesion este abierta, calculamos en vivo los faltantes pendientes sin congelarlos todavia
        if ($sesion->estado === 'abierta') {
            $idsEscaneados = $itemsGuardados->pluck('bien_id')->filter()->map(fn ($id) => (int) $id)->all();
            $pendientes = $this->consultarBienesEsperados($sesion->ubicacion_id)
                ->with('ubicacion:id,nombre')
                ->when($idsEscaneados !== [], fn ($q) => $q->whereNotIn('id', $idsEscaneados))
                ->orderBy('codigo_unico')
                ->get();

            foreach ($pendientes as $bienPendiente) {
                $filas[] = [
                    'id' => -((int) $bienPendiente->id),
                    'bien_id' => (int) $bienPendiente->id,
                    'codigo_leido' => (string) $bienPendiente->codigo_unico,
                    'codigo_patrimonial' => $bienPendiente->codigo_patrimonial,
                    'descripcion' => (string) $bienPendiente->descripcion,
                    'marca' => $bienPendiente->marca,
                    'modelo' => $bienPendiente->modelo,
                    'serie' => $bienPendiente->serie,
                    'resultado' => 'faltante',
                    'ubicacion_esperada_id' => $bienPendiente->ubicacion_id !== null ? (int) $bienPendiente->ubicacion_id : null,
                    'ubicacion_esperada_nombre' => $bienPendiente->ubicacion?->nombre,
                    'estado_bien' => (string) $bienPendiente->estado,
                    'en_baja' => (bool) $bienPendiente->en_baja,
                    'escaneado_en' => null,
                ];
            }
        }

        $coleccion = collect($filas);
        $conBien = $coleccion->whereNotNull('bien_id');

        $resumen = [
            'total_evaluados' => $coleccion->count(),
            'encontrados' => $coleccion->where('resultado', 'encontrado')->count(),
            'faltantes' => $coleccion->where('resultado', 'faltante')->count(),
            'desubicados' => $coleccion->where('resultado', 'desubicado')->count(),
            'no_registrados' => $coleccion->where('resultado', 'no_registrado')->count(),
            'estado_bueno' => $conBien->where('en_baja', false)->whereIn('estado_bien', ['N', 'B'])->count(),
            'estado_regular' => $conBien->where('en_baja', false)->where('estado_bien', 'R')->count(),
            'estado_malo' => $conBien->where('en_baja', false)->whereIn('estado_bien', ['M', 'X', 'Y'])->count(),
            'en_baja' => $conBien->where('en_baja', true)->count(),
        ];

        return [
            'sesion' => [
                'id' => (int) $sesion->id,
                'ubicacion_id' => $sesion->ubicacion_id !== null ? (int) $sesion->ubicacion_id : null,
                'ubicacion_nombre' => $sesion->ubicacion?->nombre ?? 'Inventario General (Toda la institución)',
                'tipo_etiqueta' => 'Toma de inventario',
                'nombre' => (string) $sesion->nombre,
                'estado' => (string) $sesion->estado,
                'iniciada_en' => $sesion->iniciada_en?->format('d/m/Y H:i'),
                'cerrada_en' => $sesion->cerrada_en?->format('d/m/Y H:i'),
                'observacion' => $sesion->observacion,
            ],
            'resumen' => $resumen,
            'items' => $filas,
        ];
    }

    /**
     * Genera una comparacion directa en memoria desde la lista acumulada del Modo Escaner
     * para descargar inmediatamente un reporte comparativo en PDF o Excel sin pasos extra.
     *
     * @param  list<string>  $codigosEscaneados
     * @return array<string, mixed>
     */
    public function compararLoteEscaneado(array $codigosEscaneados, ?int $ubicacionId = null): array
    {
        $ubicacion = $ubicacionId !== null ? Ubicacion::query()->find($ubicacionId) : null;

        $codigosLimpios = [];
        $vistos = [];
        foreach ($codigosEscaneados as $crudo) {
            $limpio = trim((string) $crudo);
            if ($limpio === '') {
                continue;
            }
            $clave = mb_strtolower($limpio);
            if (! isset($vistos[$clave])) {
                $vistos[$clave] = true;
                $codigosLimpios[] = $limpio;
            }
        }

        $filas = [];
        $idsEscaneados = [];

        foreach ($codigosLimpios as $codigo) {
            $bien = $this->buscarBienToleranteHid($codigo, true);

            if ($bien === null) {
                $filas[] = [
                    'id' => 0,
                    'bien_id' => null,
                    'codigo_leido' => $codigo,
                    'codigo_patrimonial' => null,
                    'descripcion' => 'Código no registrado en el catálogo institucional',
                    'marca' => null,
                    'modelo' => null,
                    'serie' => null,
                    'resultado' => 'no_registrado',
                    'ubicacion_esperada_id' => null,
                    'ubicacion_esperada_nombre' => null,
                    'estado_bien' => null,
                    'en_baja' => false,
                    'escaneado_en' => now()->format('d/m/Y H:i:s'),
                ];

                continue;
            }

            if (in_array((int) $bien->id, $idsEscaneados, true)) {
                continue;
            }
            $idsEscaneados[] = (int) $bien->id;

            $resultado = ($ubicacion !== null && (int) $bien->ubicacion_id !== (int) $ubicacion->id)
                ? 'desubicado'
                : 'encontrado';

            $filas[] = [
                'id' => (int) $bien->id,
                'bien_id' => (int) $bien->id,
                'codigo_leido' => (string) $bien->codigo_unico,
                'codigo_patrimonial' => $bien->codigo_patrimonial,
                'descripcion' => (string) $bien->descripcion,
                'marca' => $bien->marca,
                'modelo' => $bien->modelo,
                'serie' => $bien->serie,
                'resultado' => $resultado,
                'ubicacion_esperada_id' => $bien->ubicacion_id !== null ? (int) $bien->ubicacion_id : null,
                'ubicacion_esperada_nombre' => $bien->ubicacion?->nombre,
                'estado_bien' => (string) $bien->estado,
                'en_baja' => (bool) $bien->en_baja,
                'escaneado_en' => now()->format('d/m/Y H:i:s'),
            ];
        }

        // Sin ambiente de referencia no se puede saber qué falta: compararlo contra toda la institución
        // listaría miles de "faltantes". En ese caso el reporte muestra solo lo escaneado.
        $faltantes = $ubicacion === null
            ? collect()
            : $this->consultarBienesEsperados($ubicacion->id)
                ->with('ubicacion:id,nombre')
                ->when($idsEscaneados !== [], fn ($q) => $q->whereNotIn('id', $idsEscaneados))
                ->orderBy('codigo_unico')
                ->get();

        foreach ($faltantes as $bienFaltante) {
            $filas[] = [
                'id' => -((int) $bienFaltante->id),
                'bien_id' => (int) $bienFaltante->id,
                'codigo_leido' => (string) $bienFaltante->codigo_unico,
                'codigo_patrimonial' => $bienFaltante->codigo_patrimonial,
                'descripcion' => (string) $bienFaltante->descripcion,
                'marca' => $bienFaltante->marca,
                'modelo' => $bienFaltante->modelo,
                'serie' => $bienFaltante->serie,
                'resultado' => 'faltante',
                'ubicacion_esperada_id' => $bienFaltante->ubicacion_id !== null ? (int) $bienFaltante->ubicacion_id : null,
                'ubicacion_esperada_nombre' => $bienFaltante->ubicacion?->nombre,
                'estado_bien' => (string) $bienFaltante->estado,
                'en_baja' => (bool) $bienFaltante->en_baja,
                'escaneado_en' => null,
            ];
        }

        $coleccion = collect($filas);
        $conBien = $coleccion->whereNotNull('bien_id');

        return [
            'sesion' => [
                'id' => 0,
                'ubicacion_id' => $ubicacion?->id,
                'ubicacion_nombre' => $ubicacion?->nombre ?? 'Sin ambiente de referencia (solo bienes escaneados)',
                'tipo_etiqueta' => 'Comparativo rápido por escáner',
                'nombre' => 'Comparativo de escaneo acumulado',
                'estado' => 'cerrada',
                'iniciada_en' => now()->format('d/m/Y H:i'),
                'cerrada_en' => now()->format('d/m/Y H:i'),
                'observacion' => $ubicacion === null
                    ? 'Comparativo sin ambiente de referencia: se listan los bienes escaneados. Elija un ambiente para ver también faltantes y desubicados.'
                    : 'Comparativo de la lista acumulada del Modo Escáner contra los bienes activos registrados en '.$ubicacion->nombre.'.',
            ],
            'resumen' => [
                'total_evaluados' => $coleccion->count(),
                'encontrados' => $coleccion->where('resultado', 'encontrado')->count(),
                'faltantes' => $coleccion->where('resultado', 'faltante')->count(),
                'desubicados' => $coleccion->where('resultado', 'desubicado')->count(),
                'no_registrados' => $coleccion->where('resultado', 'no_registrado')->count(),
                'estado_bueno' => $conBien->where('en_baja', false)->whereIn('estado_bien', ['N', 'B'])->count(),
                'estado_regular' => $conBien->where('en_baja', false)->where('estado_bien', 'R')->count(),
                'estado_malo' => $conBien->where('en_baja', false)->whereIn('estado_bien', ['M', 'X', 'Y'])->count(),
                'en_baja' => $conBien->where('en_baja', true)->count(),
            ],
            'items' => $filas,
        ];
    }

    /**
     * Deja el detalle listo para PDF/Excel: ordena por prioridad (faltantes, desubicados, no registrados,
     * bienes de baja escaneados, encontrados) y agrega una observación en lenguaje sencillo por fila.
     *
     * @param  array<string, mixed>  $detalle
     * @return array<string, mixed>
     */
    public function prepararParaReporte(array $detalle): array
    {
        $ambienteSesion = ! empty($detalle['sesion']['ubicacion_id']) ? (string) ($detalle['sesion']['ubicacion_nombre'] ?? '') : null;
        $prioridad = ['faltante' => 0, 'desubicado' => 1, 'no_registrado' => 2, 'encontrado' => 4];

        $items = collect($detalle['items'] ?? [])
            ->map(function (array $item) use ($ambienteSesion, $prioridad) {
                $resultado = (string) ($item['resultado'] ?? '');
                $enBaja = ! empty($item['en_baja']);
                $esperado = $item['ubicacion_esperada_nombre'] ?? null;

                $item['observacion'] = match (true) {
                    $resultado === 'faltante' => 'No se escaneó. Debería estar en '.($esperado ?? 'su ambiente').'.',
                    $resultado === 'desubicado' => 'Se encontró en '.($ambienteSesion ?? 'otro ambiente').', pero está registrado en '.($esperado ?? 'otro ambiente').'.',
                    $resultado === 'no_registrado' => 'El código no existe en el catálogo. Registrar el bien o revisar la etiqueta.',
                    $enBaja => 'Bien DADO DE BAJA que sigue físicamente aquí. Revisar su retiro.',
                    default => 'Conforme.',
                };
                $item['estado_etiqueta'] = ! empty($item['estado_bien']) ? mb_strtoupper((string) $item['estado_bien']) : '—';
                $item['_orden'] = ($resultado === 'encontrado' && $enBaja) ? 3 : ($prioridad[$resultado] ?? 5);

                return $item;
            })
            ->sortBy([['_orden', 'asc'], ['codigo_leido', 'asc']])
            ->map(function (array $item) {
                unset($item['_orden']);

                return $item;
            })
            ->values()
            ->all();

        $detalle['items'] = $items;
        $detalle['resumen']['escaneados_en_baja'] = collect($items)
            ->filter(fn ($i) => ($i['resultado'] ?? '') !== 'faltante' && ! empty($i['en_baja']))
            ->count();

        return $detalle;
    }

    /**
     * Filtra los items de una sesion para exportacion PDF y Excel por resultado y estado de conservacion.
     *
     * @param  array<string, mixed>  $detalle
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function filtrarDetalleParaReporte(array $detalle, array $filtros = []): array
    {
        $resultado = isset($filtros['resultado']) ? trim((string) $filtros['resultado']) : 'todos';
        if (! in_array($resultado, ['todos', 'encontrado', 'faltante', 'desubicado', 'no_registrado'], true)) {
            $resultado = 'todos';
        }

        $conservacion = isset($filtros['conservacion']) ? trim((string) $filtros['conservacion']) : 'todos';
        if ($conservacion === 'baja') {
            $conservacion = 'en_baja';
        }
        $conservacionMap = match ($conservacion) {
            'bueno' => 'B',
            'regular' => 'R',
            'malo' => 'M',
            default => $conservacion,
        };
        if (! in_array($conservacionMap, ['todos', 'en_baja', 'N', 'B', 'R', 'M', 'X', 'Y'], true)) {
            $conservacionMap = 'todos';
        }

        $itemsFiltrados = collect($detalle['items'] ?? [])
            ->filter(function (array $item) use ($resultado, $conservacionMap) {
                if ($resultado !== 'todos' && ($item['resultado'] ?? '') !== $resultado) {
                    return false;
                }

                if ($conservacionMap === 'todos') {
                    return true;
                }

                $enBaja = ! empty($item['en_baja']);
                if ($conservacionMap === 'en_baja') {
                    return $enBaja;
                }

                if ($enBaja || empty($item['estado_bien'])) {
                    return false;
                }

                return strtoupper((string) $item['estado_bien']) === $conservacionMap;
            })
            ->values()
            ->all();

        $etiquetaResultado = match ($resultado) {
            'encontrado' => 'Solo Encontrados',
            'faltante' => 'Solo Faltantes',
            'desubicado' => 'Solo Desubicados',
            'no_registrado' => 'Solo No registrados',
            default => 'Todos los resultados',
        };

        $etiquetaConservacion = match ($conservacionMap) {
            'N' => 'N - Nuevo',
            'B' => 'B - Bueno',
            'R' => 'R - Regular',
            'M' => 'M - Malo',
            'X' => 'X - RAEE',
            'Y' => 'Y - Chatarra',
            'en_baja' => 'Dados de baja',
            default => 'Todos los estados',
        };

        $detalle['items'] = $itemsFiltrados;
        $detalle['filtros_reporte'] = [
            'resultado' => $resultado,
            'resultado_etiqueta' => $etiquetaResultado,
            'conservacion' => $conservacion,
            'conservacion_etiqueta' => $etiquetaConservacion,
            'items_mostrados' => count($itemsFiltrados),
        ];

        return $detalle;
    }

    private function clasificarBienEscaneado(SesionInventario $sesion, Bien $bien): string
    {
        if ($sesion->ubicacion_id === null) {
            return 'encontrado';
        }

        return (int) $bien->ubicacion_id === (int) $sesion->ubicacion_id
            ? 'encontrado'
            : 'desubicado';
    }

    private function consultarBienesEsperados(?int $ubicacionId)
    {
        return Bien::query()
            ->where('en_baja', false)
            ->when($ubicacionId !== null, fn ($q) => $q->where('ubicacion_id', $ubicacionId));
    }

    private function buscarBienToleranteHid(string $codigo, bool $conUbicacion = false): ?Bien
    {
        $candidatos = CodigoPatrimonialHelper::candidatosBusqueda($codigo);

        foreach ($candidatos as $cand) {
            $min = mb_strtolower($cand);
            $query = Bien::query();
            if ($conUbicacion) {
                $query->with('ubicacion:id,nombre');
            }

            $bien = (clone $query)->whereRaw('LOWER(codigo_unico) = ?', [$min])->first();
            if ($bien !== null) {
                return $bien;
            }
        }

        foreach ($candidatos as $cand) {
            $min = mb_strtolower($cand);
            $query = Bien::query();
            if ($conUbicacion) {
                $query->with('ubicacion:id,nombre');
            }

            $bien = (clone $query)
                ->whereNotNull('codigo_margesi')
                ->whereRaw('LOWER(codigo_margesi) = ?', [$min])
                ->first();
            if ($bien !== null) {
                return $bien;
            }
        }

        foreach ($candidatos as $cand) {
            $min = mb_strtolower($cand);
            $query = Bien::query();
            if ($conUbicacion) {
                $query->with('ubicacion:id,nombre');
            }

            $bien = (clone $query)
                ->whereNotNull('codigo_patrimonial')
                ->whereRaw('LOWER(codigo_patrimonial) = ?', [$min])
                ->first();
            if ($bien !== null) {
                return $bien;
            }
        }

        return null;
    }
}
