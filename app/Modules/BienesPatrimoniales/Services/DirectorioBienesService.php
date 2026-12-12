<?php

namespace App\Modules\BienesPatrimoniales\Services;

use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Models\BienHistorial;
use App\Modules\BienesPatrimoniales\Models\Ubicacion;
use App\Modules\BienesPatrimoniales\Support\CatalogosPatrimoniales;
use App\Modules\BienesPatrimoniales\Support\CodigoPatrimonialHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

final class DirectorioBienesService
{
    public function __construct(
        private readonly EtiquetasCode128Service $etiquetasService,
    ) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function listarPaginado(array $filtros, int $porPagina = 20): array
    {
        $query = $this->construirQueryFiltrada($filtros)
            ->with('ubicacion:id,nombre')
            ->orderBy('en_baja')
            ->orderBy('codigo_patrimonial')
            ->orderBy('correlativo');

        $paginador = $query->paginate($porPagina)->withQueryString();

        $items = collect($paginador->items())
            ->map(fn (Bien $bien) => $this->formatearResumen($bien))
            ->values()
            ->all();

        return [
            'data' => $items,
            'current_page' => $paginador->currentPage(),
            'last_page' => $paginador->lastPage(),
            'from' => $paginador->firstItem(),
            'to' => $paginador->lastItem(),
            'total' => $paginador->total(),
            'links' => $paginador->linkCollection()->toArray(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return list<array<string, mixed>>
     */
    public function sugerenciasRapidas(array $filtros, int $limite = 10): array
    {
        return $this->construirQueryFiltrada($filtros)
            ->with('ubicacion:id,nombre')
            ->orderBy('en_baja')
            ->orderBy('codigo_patrimonial')
            ->orderBy('correlativo')
            ->limit($limite)
            ->get()
            ->map(fn (Bien $bien) => $this->formatearResumen($bien))
            ->values()
            ->all();
    }

    /**
     * Verifica si ya existe un bien con el par Codigo patrimonial + Correlativo (para aviso emergente en registro manual).
     *
     * @return array<string, mixed>|null
     */
    public function buscarPorPatrimonialYCorrelativo(?string $codigoPatrimonial, ?string $correlativo, ?int $excluirId = null): ?array
    {
        $pat = CodigoPatrimonialHelper::normalizarCodigoPatrimonial($codigoPatrimonial);
        $corr = CodigoPatrimonialHelper::normalizarCorrelativo($correlativo);

        if ($pat === null || $corr === null) {
            return null;
        }

        $bien = Bien::query()
            ->with('ubicacion:id,nombre')
            ->where('codigo_patrimonial', $pat)
            ->where('correlativo', $corr)
            ->when($excluirId !== null && $excluirId > 0, fn ($q) => $q->where('id', '<>', $excluirId))
            ->first();

        return $bien !== null ? $this->formatearResumen($bien) : null;
    }

    /**
     * @return array{total:int, activos:int, alerta_estado:int, en_baja:int}
     */
    public function metricasGenerales(?int $ubicacionId = null): array
    {
        $base = Bien::query();
        if ($ubicacionId !== null && $ubicacionId > 0) {
            $base->where('ubicacion_id', $ubicacionId);
        }

        $total = (clone $base)->count();
        $activos = (clone $base)->where('en_baja', false)->count();
        $alertaEstado = (clone $base)
            ->where('en_baja', false)
            ->whereIn('estado', ['R', 'M', 'X', 'Y'])
            ->count();
        $enBaja = (clone $base)->where('en_baja', true)->count();

        return [
            'total' => $total,
            'activos' => $activos,
            'alerta_estado' => $alertaEstado,
            'en_baja' => $enBaja,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function obtenerFichaCompleta(Bien $bien): array
    {
        $bien->loadMissing('ubicacion:id,nombre');

        $historialFilas = BienHistorial::query()
            ->where('bien_id', $bien->id)
            ->orderByDesc('creado_en')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $mapaUbicaciones = Ubicacion::query()->pluck('nombre', 'id')->all();

        $historial = $historialFilas->map(function (BienHistorial $h) use ($mapaUbicaciones) {
            $antes = $h->antes ?? null;
            $despues = $h->despues ?? null;

            if (is_array($antes) && isset($antes['ubicacion_id']) && ! isset($antes['ubicacion_nombre'])) {
                $antes['ubicacion_nombre'] = $mapaUbicaciones[(int) $antes['ubicacion_id']] ?? null;
            }
            if (is_array($despues) && isset($despues['ubicacion_id']) && ! isset($despues['ubicacion_nombre'])) {
                $despues['ubicacion_nombre'] = $mapaUbicaciones[(int) $despues['ubicacion_id']] ?? null;
            }

            return [
                'id' => (int) $h->id,
                'accion' => (string) $h->accion,
                'antes' => $antes,
                'despues' => $despues,
                'motivo' => $h->motivo,
                'usuario_id' => (int) $h->usuario_id,
                'creado_en' => $h->creado_en?->format('d/m/Y H:i'),
            ];
        })->values()->all();

        return array_merge($this->formatearResumen($bien), [
            'barcode_data_uri' => $this->etiquetasService->generarDataUriIndividual($bien->codigo_unico),
            'historial' => $historial,
        ]);
    }

    /**
     * Busqueda instantanea al disparar el escaner HID o lector por camara.
     * Identifica por los 12 digitos (Codigo patrimonial + Correlativo), con o sin guion, o por Codigo Margesi.
     *
     * @return array<string, mixed>|null
     */
    public function buscarPorCodigoEscaneado(string $codigo): ?array
    {
        $limpio = trim($codigo);
        if ($limpio === '') {
            return null;
        }

        $partes = CodigoPatrimonialHelper::extraerPartesSbn($limpio);
        if ($partes !== null) {
            $bien = Bien::query()
                ->where('codigo_patrimonial', $partes['codigo_patrimonial'])
                ->where('correlativo', $partes['correlativo'])
                ->first();

            if ($bien !== null) {
                return $this->obtenerFichaCompleta($bien);
            }
        }

        $candidatos = $this->candidatosCodigoHid($limpio);

        foreach ($candidatos as $candidato) {
            $minuscula = mb_strtolower($candidato);

            $bien = Bien::query()
                ->whereRaw('LOWER(codigo_unico) = ?', [$minuscula])
                ->first();

            if ($bien !== null) {
                return $this->obtenerFichaCompleta($bien);
            }
        }

        foreach ($candidatos as $candidato) {
            $minuscula = mb_strtolower($candidato);

            $bien = Bien::query()
                ->whereNotNull('codigo_margesi')
                ->whereRaw('LOWER(codigo_margesi) = ?', [$minuscula])
                ->first();

            if ($bien !== null) {
                return $this->obtenerFichaCompleta($bien);
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function candidatosCodigoHid(string $codigo): array
    {
        return CodigoPatrimonialHelper::candidatosBusqueda($codigo);
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function datosParaExportacionGeneral(array $filtros): array
    {
        $bienes = $this->construirQueryFiltrada($filtros)
            ->with('ubicacion:id,nombre')
            ->orderBy('en_baja')
            ->orderBy('ubicacion_id')
            ->orderBy('codigo_patrimonial')
            ->orderBy('correlativo')
            ->get();

        $ubicacionFiltro = null;
        if (! empty($filtros['ubicacion_id']) && is_numeric($filtros['ubicacion_id'])) {
            $ubicacionFiltro = Ubicacion::query()->whereKey((int) $filtros['ubicacion_id'])->value('nombre');
        }

        $criterio = $this->resolverCriterioExportacion($filtros);
        $criterioExplicito = in_array(trim((string) ($filtros['criterio'] ?? '')), ['todos', 'operativos', 'buenos', 'regulares', 'baja', 'N', 'B', 'R', 'M', 'X', 'Y'], true);
        $etiquetaCriterio = ! $criterioExplicito ? $this->describirFiltrosExportacion($filtros) : match ($criterio) {
            'operativos' => 'Solo activos (sin baja)',
            'buenos' => 'Solo N - Nuevo y B - Bueno (activos)',
            'regulares' => 'Solo R - Regular (activos)',
            'baja' => 'Solo Dados de baja (con resolución)',
            'N', 'B', 'R', 'M', 'X', 'Y' => 'Solo '.CatalogosPatrimoniales::etiquetaEstado($criterio).' (activos)',
            default => 'Todos (activos y dados de baja)',
        };

        $buscarFiltro = isset($filtros['buscar']) ? trim((string) $filtros['buscar']) : '';
        $filas = $bienes->map(fn (Bien $b) => $this->formatearResumen($b))->values()->all();
        $estadoFiltroRaw = ! empty($filtros['estado']) ? CatalogosPatrimoniales::normalizarEstado($filtros['estado']) : null;

        return [
            'generado_en' => now()->format('d/m/Y H:i'),
            'ubicacion_filtro' => $ubicacionFiltro ?? 'Todos los ambientes institucionales',
            'buscar_filtro' => $buscarFiltro !== '' ? $buscarFiltro : null,
            'criterio' => $criterio,
            'criterio_etiqueta' => $etiquetaCriterio,
            'condicion_etiqueta' => $etiquetaCriterio,
            'estado_filtro' => $estadoFiltroRaw !== null ? CatalogosPatrimoniales::etiquetaEstado($estadoFiltroRaw) : 'Todos',
            'resumen' => [
                'total' => count($filas),
                'nuevo' => $bienes->where('en_baja', false)->where('estado', 'N')->count(),
                'bueno' => $bienes->where('en_baja', false)->whereIn('estado', ['N', 'B'])->count(),
                'regular' => $bienes->where('en_baja', false)->where('estado', 'R')->count(),
                'malo' => $bienes->where('en_baja', false)->whereIn('estado', ['M', 'X', 'Y'])->count(),
                'en_baja' => $bienes->where('en_baja', true)->count(),
            ],
            'bienes' => $filas,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatearResumen(Bien $bien): array
    {
        $fechaRegIso = $bien->fecha_registro?->format('Y-m-d');
        $fechaRegLegible = $bien->fecha_registro?->format('d/m/Y');

        return [
            'id' => (int) $bien->id,
            'codigo_patrimonial' => (string) $bien->codigo_patrimonial,
            'correlativo' => (string) $bien->correlativo,
            'codigo_margesi' => $bien->codigo_margesi,
            'codigo_unico' => (string) $bien->codigo_unico,
            'descripcion' => (string) $bien->descripcion,
            'marca' => $bien->marca,
            'modelo' => $bien->modelo,
            'color' => $bien->color,
            'serie' => $bien->serie,
            'estado' => (string) $bien->estado,
            'estado_etiqueta' => (string) $bien->estado,
            'estado_nombre' => CatalogosPatrimoniales::nombreEstado($bien->estado),
            'fecha_registro' => $fechaRegIso,
            'fecha_registro_legible' => $fechaRegLegible,
            'fecha_entrada' => $fechaRegIso,
            'fecha_entrada_legible' => $fechaRegLegible,
            'ubicacion_id' => (int) $bien->ubicacion_id,
            'ubicacion_nombre' => $bien->ubicacion?->nombre,
            'created_at_fecha' => $bien->created_at?->format('Y-m-d'),
            'created_at_legible' => $bien->created_at?->format('d/m/Y'),
            'en_baja' => (bool) $bien->en_baja,
            'doc_baja' => $bien->doc_baja,
            'fecha_baja' => $bien->fecha_baja?->format('Y-m-d'),
            'fecha_baja_legible' => $bien->fecha_baja?->format('d/m/Y'),
            'motivo_baja' => $bien->motivo_baja,
            'motivo_baja_etiqueta' => CatalogosPatrimoniales::etiquetaCausalBaja($bien->motivo_baja),
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function construirQueryFiltrada(array $filtros): Builder
    {
        $query = Bien::query();

        $buscar = isset($filtros['buscar']) ? trim((string) $filtros['buscar']) : '';
        if ($buscar !== '') {
            $variantes = CodigoPatrimonialHelper::variantesTerminoParcial($buscar);
            $patrones = array_map(function (string $termino): string {
                $escapado = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($termino));

                return '%'.$escapado.'%';
            }, $variantes);

            $patronPrincipal = $patrones[0];
            $query->where(function (Builder $sub) use ($patrones, $patronPrincipal) {
                foreach ($patrones as $idx => $patron) {
                    if ($idx === 0) {
                        $sub->whereRaw('LOWER(codigo_unico) LIKE ?', [$patron]);
                    } else {
                        $sub->orWhereRaw('LOWER(codigo_unico) LIKE ?', [$patron]);
                    }
                    $sub->orWhereRaw('LOWER(codigo_patrimonial) LIKE ?', [$patron]);
                }

                $sub->orWhereRaw('LOWER(correlativo) LIKE ?', [$patronPrincipal])
                    ->orWhereRaw('LOWER(COALESCE(codigo_margesi, \'\')) LIKE ?', [$patronPrincipal])
                    ->orWhereRaw('LOWER(descripcion) LIKE ?', [$patronPrincipal])
                    ->orWhereRaw('LOWER(COALESCE(marca, \'\')) LIKE ?', [$patronPrincipal])
                    ->orWhereRaw('LOWER(COALESCE(modelo, \'\')) LIKE ?', [$patronPrincipal])
                    ->orWhereRaw('LOWER(COALESCE(serie, \'\')) LIKE ?', [$patronPrincipal])
                    ->orWhereRaw('LOWER(COALESCE(doc_baja, \'\')) LIKE ?', [$patronPrincipal]);
            });
        }

        if (! empty($filtros['ubicacion_id']) && is_numeric($filtros['ubicacion_id'])) {
            $query->where('ubicacion_id', (int) $filtros['ubicacion_id']);
        }

        // Fecha de entrada (campo 10, fecha de registro), fecha de baja (campo 13) o fecha de carga en el sistema.
        $campoFechaRaw = (string) ($filtros['campo_fecha'] ?? 'fecha_registro');
        $campoFecha = match ($campoFechaRaw) {
            'fecha_registro', 'fecha_entrada' => 'fecha_registro',
            'fecha_baja' => 'fecha_baja',
            default => 'created_at',
        };
        $fechaDesde = isset($filtros['fecha_desde']) ? trim((string) $filtros['fecha_desde']) : '';
        $fechaHasta = isset($filtros['fecha_hasta']) ? trim((string) $filtros['fecha_hasta']) : '';

        if ($fechaDesde !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde) === 1) {
            $query->whereDate($campoFecha, '>=', $fechaDesde);
        }
        if ($fechaHasta !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta) === 1) {
            $query->whereDate($campoFecha, '<=', $fechaHasta);
        }

        // Campo 14: causal de baja SBN (una letra). Solo tiene sentido entre los bienes dados de baja.
        $motivoBaja = isset($filtros['motivo_baja']) ? strtoupper(trim((string) $filtros['motivo_baja'])) : '';
        if ($motivoBaja !== '' && array_key_exists($motivoBaja, CatalogosPatrimoniales::CAUSALES_BAJA)) {
            $query->where('en_baja', true)->where('motivo_baja', $motivoBaja);
        }

        if (! empty($filtros['estado'])) {
            $estadoNorm = CatalogosPatrimoniales::normalizarEstado($filtros['estado']);
            if ($estadoNorm !== null) {
                $query->where('estado', $estadoNorm);
            }
        }

        $criterioExplicito = isset($filtros['criterio']) ? trim((string) $filtros['criterio']) : '';
        if (in_array($criterioExplicito, ['N', 'B', 'R', 'M', 'X', 'Y'], true)) {
            $query->where('en_baja', false)->where('estado', $criterioExplicito);

            return $query;
        }
        if (in_array($criterioExplicito, ['todos', 'operativos', 'buenos', 'regulares', 'baja'], true)) {
            match ($criterioExplicito) {
                'operativos' => $query->where('en_baja', false),
                'buenos' => $query->where('en_baja', false)->whereIn('estado', ['N', 'B']),
                'regulares' => $query->where('en_baja', false)->where('estado', 'R'),
                'baja' => $query->where('en_baja', true),
                default => null,
            };

            return $query;
        }

        $condicion = (string) ($filtros['condicion'] ?? 'todos');
        if ($condicion === 'activos') {
            $query->where('en_baja', false);
        } elseif ($condicion === 'baja') {
            $query->where('en_baja', true);
        }

        return $query;
    }

    /**
     * Texto legible de los filtros usados, para la cabecera del Excel y del PDF
     * (ej. "Dados de baja · Motivo: X - RAEE · Fecha de baja: 01/01/2025 a 31/12/2025").
     *
     * @param  array<string, mixed>  $filtros
     */
    private function describirFiltrosExportacion(array $filtros): string
    {
        $partes = [match ((string) ($filtros['condicion'] ?? 'todos')) {
            'activos' => 'Solo activos (sin baja)',
            'baja' => 'Solo dados de baja',
            default => 'Activos y dados de baja',
        }];

        $estado = ! empty($filtros['estado']) ? CatalogosPatrimoniales::normalizarEstado($filtros['estado']) : null;
        if ($estado !== null) {
            $partes[] = 'Estado: '.CatalogosPatrimoniales::etiquetaEstado($estado);
        }

        $motivo = strtoupper(trim((string) ($filtros['motivo_baja'] ?? '')));
        if ($motivo !== '' && array_key_exists($motivo, CatalogosPatrimoniales::CAUSALES_BAJA)) {
            $partes[] = 'Motivo de baja: '.$motivo.' - '.CatalogosPatrimoniales::CAUSALES_BAJA[$motivo];
        }

        $desde = trim((string) ($filtros['fecha_desde'] ?? ''));
        $hasta = trim((string) ($filtros['fecha_hasta'] ?? ''));
        if ($desde !== '' || $hasta !== '') {
            $nombreFecha = match ((string) ($filtros['campo_fecha'] ?? 'fecha_registro')) {
                'fecha_baja' => 'Fecha de baja',
                'created_at' => 'Carga en el sistema',
                default => 'Fecha de entrada',
            };
            $formato = fn (string $f) => $f !== '' ? Carbon::parse($f)->format('d/m/Y') : '…';
            $partes[] = $nombreFecha.': '.$formato($desde).' a '.$formato($hasta);
        }

        return implode(' · ', $partes);
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function resolverCriterioExportacion(array $filtros): string
    {
        $criterio = isset($filtros['criterio']) ? trim((string) $filtros['criterio']) : '';
        if (in_array($criterio, ['todos', 'operativos', 'buenos', 'regulares', 'baja', 'N', 'B', 'R', 'M', 'X', 'Y'], true)) {
            return $criterio;
        }

        $condicion = (string) ($filtros['condicion'] ?? 'todos');
        $estadoNorm = ! empty($filtros['estado']) ? CatalogosPatrimoniales::normalizarEstado($filtros['estado']) : null;

        if ($condicion === 'baja') {
            return 'baja';
        }
        if (in_array($estadoNorm, ['N', 'B'], true)) {
            return 'buenos';
        }
        if ($estadoNorm === 'R') {
            return 'regulares';
        }
        if ($condicion === 'activos') {
            return 'operativos';
        }

        return 'todos';
    }
}
