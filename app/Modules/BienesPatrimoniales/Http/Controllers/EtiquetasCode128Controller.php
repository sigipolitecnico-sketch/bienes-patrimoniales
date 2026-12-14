<?php

namespace App\Modules\BienesPatrimoniales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\BienesPatrimoniales\Reports\EtiquetasCode128Report;
use App\Modules\BienesPatrimoniales\Services\CatalogoUbicacionesService;
use App\Modules\BienesPatrimoniales\Services\DirectorioBienesService;
use App\Modules\BienesPatrimoniales\Services\EtiquetasCode128Service;
use App\Modules\BienesPatrimoniales\Support\CatalogosPatrimoniales;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final class EtiquetasCode128Controller extends Controller
{
    public function __construct(
        private readonly EtiquetasCode128Service $etiquetasService,
        private readonly EtiquetasCode128Report $reportePdf,
        private readonly DirectorioBienesService $directorio,
        private readonly CatalogoUbicacionesService $ubicaciones,
    ) {}

    /**
     * Seleccion libre e impresion masiva de etiquetas Code 128 en formato unico fijo A4 5x10 (50 etiquetas por hoja).
     */
    public function index(Request $request): Response
    {
        $filtros = $this->extraerFiltros($request);
        $idsPreseleccionados = $this->extraerListaEnteros($request->input('ids', $request->input('bien_ids', [])));

        return Inertia::render('BienesPatrimoniales/Etiquetas/Index', [
            'moduloActual' => 'bienes',
            'filtros' => $filtros,
            'bienes' => $this->directorio->listarPaginado($filtros, 25),
            'ubicacionesActivas' => $this->ubicaciones->opcionesActivas(),
            'opcionesEstado' => CatalogosPatrimoniales::opcionesEstado(),
            'idsPreseleccionados' => $idsPreseleccionados,
            'fechaHoy' => now()->toDateString(),
            'maxEtiquetasPorBloque' => EtiquetasCode128Service::MAX_ETIQUETAS_POR_BLOQUE,
        ]);
    }

    public function vistaImpresion(Request $request): Response
    {
        $modoSeleccion = $request->input('modo_seleccion') === 'filtros' ? 'filtros' : 'manual';
        $ids = $this->extraerListaEnteros($request->input('ids', $request->input('bien_ids', [])));
        $idsExcluidos = $this->extraerListaEnteros($request->input('ids_excluidos', []));
        $filtros = $this->extraerFiltros($request);
        $copias = max(1, min(20, (int) $request->input('copias', 1)));
        $bloque = $request->filled('bloque') ? max(1, (int) $request->input('bloque')) : 1;

        $lote = $this->etiquetasService->generarLote(
            queryBaseFiltrada: $this->directorio->construirQueryFiltrada($filtros),
            modoSeleccion: $modoSeleccion,
            bienIds: $ids,
            idsExcluidos: $idsExcluidos,
            copiasPorBien: $copias,
            bloqueSolicitado: $bloque,
        );

        return Inertia::render('BienesPatrimoniales/Etiquetas/Imprimir', [
            'moduloActual' => 'bienes',
            'modoSeleccion' => $modoSeleccion,
            'filtros' => $filtros,
            'bienIds' => $ids,
            'idsExcluidos' => $idsExcluidos,
            'copias' => $copias,
            'etiquetas' => $lote['etiquetas'],
            'loteMeta' => [
                'total_bienes' => $lote['total_bienes'],
                'total_etiquetas' => $lote['total_etiquetas'],
                'etiquetas_por_hoja' => $lote['etiquetas_por_hoja'],
                'bienes_en_bloque' => $lote['bienes_en_bloque'],
                'bloque_actual' => $lote['bloque_actual'],
                'total_bloques' => $lote['total_bloques'],
                'bienes_por_bloque' => $lote['bienes_por_bloque'],
                'max_etiquetas_bloque' => $lote['max_etiquetas_bloque'],
                'etiqueta_desde' => $lote['etiqueta_desde'],
                'etiqueta_hasta' => $lote['etiqueta_hasta'],
                'requiere_bloques' => $lote['requiere_bloques'],
            ],
        ]);
    }

    public function descargarPdf(Request $request): SymfonyResponse
    {
        // El inventario es acumulativo: con decenas de miles de bienes esto pasa de 30 s.
        @set_time_limit(300);

        $modoSeleccion = $request->input('modo_seleccion') === 'filtros' ? 'filtros' : 'manual';
        $ids = $this->extraerListaEnteros($request->input('ids', $request->input('bien_ids', [])));
        $idsExcluidos = $this->extraerListaEnteros($request->input('ids_excluidos', []));
        $filtros = $this->extraerFiltros($request);
        $copias = max(1, min(20, (int) $request->input('copias', 1)));
        $bloque = $request->filled('bloque') ? max(1, (int) $request->input('bloque')) : 1;

        $lote = $this->etiquetasService->generarLote(
            queryBaseFiltrada: $this->directorio->construirQueryFiltrada($filtros),
            modoSeleccion: $modoSeleccion,
            bienIds: $ids,
            idsExcluidos: $idsExcluidos,
            copiasPorBien: $copias,
            bloqueSolicitado: $bloque,
        );

        $etiquetas = $lote['etiquetas'];
        if ($etiquetas === []) {
            throw ValidationException::withMessages([
                'bien_ids' => 'Seleccione al menos un bien para generar el PDF de etiquetas Code 128.',
            ]);
        }

        $sufijoBloque = $lote['requiere_bloques'] ? "_bloque{$lote['bloque_actual']}de{$lote['total_bloques']}" : '';
        $nombre = $lote['total_bienes'] === 1
            ? 'etiquetas_code128_'.($etiquetas[0]['codigo_barras'] ?? $etiquetas[0]['codigo_unico'] ?? 'sigi').'.pdf'
            : 'etiquetas_code128_5x10_'.count($etiquetas).$sufijoBloque.'.pdf';

        return $this->reportePdf->descargar(
            etiquetas: $etiquetas,
            nombreArchivo: $nombre,
        );
    }

    /**
     * @return array<string, string>
     */
    private function extraerFiltros(Request $request): array
    {
        $criterio = trim((string) $request->input('criterio', 'operativos'));
        if (! in_array($criterio, ['operativos', 'buenos', 'regulares', 'baja', 'todos'], true)) {
            $criterio = 'operativos';
        }

        $campoFecha = trim((string) $request->input('campo_fecha', 'fecha_registro'));
        if (! in_array($campoFecha, ['created_at', 'fecha_registro', 'fecha_entrada', 'fecha_baja'], true)) {
            $campoFecha = 'fecha_registro';
        }
        if ($campoFecha === 'fecha_entrada') {
            $campoFecha = 'fecha_registro';
        }

        $estado = trim((string) $request->input('estado', ''));
        $estadoNorm = $estado !== '' ? (CatalogosPatrimoniales::normalizarEstado($estado) ?? '') : '';

        return [
            'criterio' => $criterio,
            'estado' => $estadoNorm,
            'motivo_baja' => array_key_exists($motivo = strtoupper(trim((string) $request->input('motivo_baja', ''))), CatalogosPatrimoniales::CAUSALES_BAJA) ? $motivo : '',
            'ubicacion_id' => trim((string) $request->input('ubicacion_id', '')),
            'buscar' => trim((string) $request->input('buscar', '')),
            'campo_fecha' => $campoFecha,
            'fecha_desde' => trim((string) $request->input('fecha_desde', '')),
            'fecha_hasta' => trim((string) $request->input('fecha_hasta', '')),
        ];
    }

    /**
     * @return list<int>
     */
    private function extraerListaEnteros(mixed $entrada): array
    {
        if (is_string($entrada)) {
            $partes = preg_split('/[,;\s]+/', trim($entrada)) ?: [];

            return array_values(array_unique(array_filter(array_map('intval', $partes), fn (int $n) => $n > 0)));
        }

        if (is_array($entrada)) {
            return array_values(array_unique(array_filter(array_map('intval', $entrada), fn (int $n) => $n > 0)));
        }

        return [];
    }
}
