<?php

namespace App\Modules\BienesPatrimoniales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\BienesPatrimoniales\Exports\SesionInventarioExport;
use App\Modules\BienesPatrimoniales\Http\Requests\AbrirSesionInventarioRequest;
use App\Modules\BienesPatrimoniales\Http\Requests\CerrarSesionInventarioRequest;
use App\Modules\BienesPatrimoniales\Http\Requests\EscanearSesionInventarioRequest;
use App\Modules\BienesPatrimoniales\Models\SesionInventario;
use App\Modules\BienesPatrimoniales\Reports\SesionInventarioReport;
use App\Modules\BienesPatrimoniales\Services\CatalogoUbicacionesService;
use App\Modules\BienesPatrimoniales\Services\SesionesInventarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final class SesionInventarioController extends Controller
{
    public function __construct(
        private readonly SesionesInventarioService $sesionesService,
        private readonly CatalogoUbicacionesService $ubicaciones,
        private readonly SesionInventarioReport $reportePdf,
    ) {}

    public function index(Request $request): Response
    {
        $estado = (string) $request->query('estado', '');
        $buscar = trim((string) $request->query('buscar', ''));

        return Inertia::render('BienesPatrimoniales/Inventario/Index', [
            'moduloActual' => 'bienes',
            'filtros' => [
                'buscar' => $buscar,
                'estado' => $estado,
            ],
            'ubicacionesActivas' => $this->ubicaciones->opcionesActivas(),
            'sesiones' => $this->sesionesService->listar(
                $estado !== '' ? $estado : null,
                $buscar !== '' ? $buscar : null,
            ),
        ]);
    }

    public function store(AbrirSesionInventarioRequest $request): RedirectResponse
    {
        $sesion = $this->sesionesService->abrir($request->validated());

        return redirect()
            ->route('bienes.inventario.show', $sesion)
            ->with('exito', "Toma de inventario '{$sesion->nombre}' iniciada. Puede comenzar a escanear etiquetas.");
    }

    public function show(SesionInventario $sesion): Response
    {
        return Inertia::render('BienesPatrimoniales/Inventario/Show', [
            'moduloActual' => 'bienes',
            'detalle' => $this->sesionesService->obtenerDetalleCompleto($sesion),
        ]);
    }

    public function escanear(EscanearSesionInventarioRequest $request, SesionInventario $sesion): RedirectResponse
    {
        $item = $this->sesionesService->registrarEscaneo($sesion, (string) $request->validated('codigo'));

        $etiqueta = match ($item->resultado) {
            'encontrado' => 'Encontrado en su ubicación',
            'desubicado' => 'Desubicado (pertenece a otro ambiente)',
            'no_registrado' => 'Código no registrado en el catálogo',
            default => $item->resultado,
        };

        return redirect()
            ->route('bienes.inventario.show', $sesion)
            ->with('exito', "Código '{$item->codigo_leido}': {$etiqueta}.");
    }

    public function cerrar(CerrarSesionInventarioRequest $request, SesionInventario $sesion): RedirectResponse
    {
        $cerrada = $this->sesionesService->cerrar($sesion, $request->validated('observacion'));

        return redirect()
            ->route('bienes.inventario.show', $cerrada)
            ->with('exito', "Sesión '{$cerrada->nombre}' cerrada y fotografía de inventario congelada. Los reportes PDF y Excel están listos para descarga.");
    }

    public function exportarExcel(Request $request, SesionInventario $sesion): BinaryFileResponse
    {
        // El inventario es acumulativo: con decenas de miles de bienes esto pasa de 30 s.
        @set_time_limit(300);

        $detalle = $this->sesionesService->filtrarDetalleParaReporte(
            $this->sesionesService->obtenerDetalleCompleto($sesion),
            $this->extraerFiltrosReporte($request),
        );
        $slug = Str::slug($sesion->nombre, '_');

        return (new SesionInventarioExport($detalle))->descargar("reporte_sesion_{$sesion->id}_{$slug}.xlsx");
    }

    public function exportarPdf(Request $request, SesionInventario $sesion): SymfonyResponse
    {
        // El inventario es acumulativo: con decenas de miles de bienes esto pasa de 30 s.
        @set_time_limit(300);

        $detalle = $this->sesionesService->filtrarDetalleParaReporte(
            $this->sesionesService->obtenerDetalleCompleto($sesion),
            $this->extraerFiltrosReporte($request),
        );
        $slug = Str::slug($sesion->nombre, '_');

        return $this->reportePdf->descargar(
            $detalle,
            "reporte_sesion_{$sesion->id}_{$slug}.pdf",
        );
    }

    /**
     * @return array{resultado:string, conservacion:string}
     */
    private function extraerFiltrosReporte(Request $request): array
    {
        return [
            'resultado' => (string) $request->query('resultado', 'todos'),
            'conservacion' => (string) $request->query('conservacion', 'todos'),
        ];
    }
}
