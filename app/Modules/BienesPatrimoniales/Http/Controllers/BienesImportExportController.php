<?php

namespace App\Modules\BienesPatrimoniales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\BienesPatrimoniales\Exports\InventarioGeneralExport;
use App\Modules\BienesPatrimoniales\Exports\PlantillaBienesImportExport;
use App\Modules\BienesPatrimoniales\Http\Requests\ConfirmarBienesExcelRequest;
use App\Modules\BienesPatrimoniales\Http\Requests\PrevisualizarBienesExcelRequest;
use App\Modules\BienesPatrimoniales\Http\Requests\ResolverUbicacionesExcelRequest;
use App\Modules\BienesPatrimoniales\Reports\InventarioGeneralReport;
use App\Modules\BienesPatrimoniales\Services\CatalogoUbicacionesService;
use App\Modules\BienesPatrimoniales\Services\DirectorioBienesService;
use App\Modules\BienesPatrimoniales\Services\EtiquetasCode128Service;
use App\Modules\BienesPatrimoniales\Services\ImportarBienesExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final class BienesImportExportController extends Controller
{
    public function __construct(
        private readonly DirectorioBienesService $directorio,
        private readonly CatalogoUbicacionesService $ubicaciones,
        private readonly ImportarBienesExcelService $importador,
        private readonly InventarioGeneralReport $reporteGeneralPdf,
    ) {}

    public function importarIndex(Request $request): Response
    {
        $loteId = $request->query('lote');

        return Inertia::render('BienesPatrimoniales/Importar/Index', [
            'moduloActual' => 'bienes',
            'previsualizacion' => is_string($loteId) ? $this->importador->obtenerPrevisualizacion($loteId) : null,
            'ubicacionesActivas' => $this->ubicaciones->opcionesActivas(),
        ]);
    }

    public function plantilla(): BinaryFileResponse
    {
        return Excel::download(new PlantillaBienesImportExport, 'plantilla_bienes_patrimoniales_sigi.xlsx');
    }

    public function previsualizar(PrevisualizarBienesExcelRequest $request): RedirectResponse
    {
        // El inventario es acumulativo: con decenas de miles de bienes esto pasa de 30 s.
        @set_time_limit(300);

        $ubicacionDefectoId = $request->filled('ubicacion_defecto_id')
            ? (int) $request->input('ubicacion_defecto_id')
            : null;

        $resumen = $this->importador->previsualizar($request->file('archivo'), $ubicacionDefectoId);

        return redirect()->route('bienes.importar.index', [
            'lote' => $resumen['lote_id'],
        ]);
    }

    public function resolverUbicaciones(ResolverUbicacionesExcelRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $resumen = $this->importador->resolverUbicacionesPendientes(
            loteId: (string) $datos['lote_id'],
            decisiones: $datos['decisiones'],
        );

        return redirect()
            ->route('bienes.importar.index', ['lote' => $resumen['lote_id']])
            ->with('exito', 'Emparejamiento de ambientes aplicado a todas las filas correspondientes.');
    }

    public function confirmar(ConfirmarBienesExcelRequest $request): RedirectResponse
    {
        // El inventario es acumulativo: con decenas de miles de bienes esto pasa de 30 s.
        @set_time_limit(300);

        $datos = $request->validated();
        $resultado = $this->importador->confirmar(
            loteId: (string) $datos['lote_id'],
            omitirErrores: (bool) ($datos['omitir_errores'] ?? false),
        );

        $partes = [
            "{$resultado['creados']} alta(s)",
            "{$resultado['actualizados']} actualización(es)",
        ];
        if (($resultado['ubicaciones_creadas'] ?? 0) > 0) {
            $partes[] = "{$resultado['ubicaciones_creadas']} ambiente(s) nuevo(s) creado(s)";
        }
        if ($resultado['omitidos'] > 0) {
            $partes[] = "{$resultado['omitidos']} fila(s) omitida(s)";
        }

        $operativosIds = $resultado['operativos_ids'] ?? [];

        return redirect()
            ->route('bienes.index')
            ->with('exito', 'Importación patrimonial completada: '.implode(', ', $partes).'.')
            ->with('importacion_etiquetas', [
                'total_operativos' => count($operativosIds),
                'ubicacion_defecto_id' => $resultado['ubicacion_defecto_id'] ?? null,
                'fecha_hoy' => now()->toDateString(),
                'ids_preview' => count($operativosIds) <= EtiquetasCode128Service::MAX_ETIQUETAS_POR_BLOQUE ? $operativosIds : [],
            ]);
    }

    public function exportarExcel(Request $request): BinaryFileResponse
    {
        // El inventario es acumulativo: con decenas de miles de bienes esto pasa de 30 s.
        @set_time_limit(300);

        $datos = $this->directorio->datosParaExportacionGeneral($this->extraerFiltros($request));

        return (new InventarioGeneralExport($datos))->descargar('inventario_bienes_'.now()->format('Ymd_His').'.xlsx');
    }

    public function exportarPdf(Request $request): SymfonyResponse
    {
        // El inventario es acumulativo: con decenas de miles de bienes esto pasa de 30 s.
        @set_time_limit(300);

        $datos = $this->directorio->datosParaExportacionGeneral($this->extraerFiltros($request));

        return $this->reporteGeneralPdf->descargar(
            $datos,
            'inventario_bienes_'.now()->format('Ymd_His').'.pdf',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function extraerFiltros(Request $request): array
    {
        return [
            'criterio' => (string) $request->query('criterio', ''),
            'buscar' => (string) $request->query('buscar', ''),
            'ubicacion_id' => (string) $request->query('ubicacion_id', ''),
            'estado' => (string) $request->query('estado', ''),
            'condicion' => (string) $request->query('condicion', 'todos'),
            'motivo_baja' => (string) $request->query('motivo_baja', ''),
            'campo_fecha' => (string) $request->query('campo_fecha', 'fecha_registro'),
            'fecha_desde' => (string) $request->query('fecha_desde', ''),
            'fecha_hasta' => (string) $request->query('fecha_hasta', ''),
        ];
    }
}
