<?php

namespace App\Modules\BienesPatrimoniales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\BienesPatrimoniales\Http\Requests\GuardarBienRequest;
use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Services\CatalogoUbicacionesService;
use App\Modules\BienesPatrimoniales\Services\DirectorioBienesService;
use App\Modules\BienesPatrimoniales\Services\GuardarBienService;
use App\Modules\BienesPatrimoniales\Support\CatalogosPatrimoniales;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class BienController extends Controller
{
    public function __construct(
        private readonly DirectorioBienesService $directorio,
        private readonly CatalogoUbicacionesService $ubicaciones,
        private readonly GuardarBienService $guardarBien,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        if ($request->hasAny(['buscar', 'ubicacion_id', 'estado', 'condicion', 'motivo_baja', 'page'])) {
            return redirect()->route('bienes.catalogo', $request->query());
        }

        return Inertia::render('BienesPatrimoniales/Index', [
            'moduloActual' => 'bienes',
            'metricas' => $this->directorio->metricasGenerales(null),
            'ubicacionesActivas' => $this->ubicaciones->opcionesActivas(),
            'opcionesEstado' => CatalogosPatrimoniales::opcionesEstado(),
            'opcionesCausalBaja' => CatalogosPatrimoniales::opcionesCausalBaja(),
            'fechaSugeridaHoy' => now()->toDateString(),
            'importacionEtiquetas' => $request->session()->get('importacion_etiquetas'),
        ]);
    }

    public function catalogo(Request $request): Response
    {
        $filtros = [
            'buscar' => (string) $request->query('buscar', ''),
            'ubicacion_id' => (string) $request->query('ubicacion_id', ''),
            'estado' => (string) $request->query('estado', ''),
            'condicion' => (string) $request->query('condicion', 'todos'),
            'motivo_baja' => (string) $request->query('motivo_baja', ''),
        ];

        $ubicacionMetrica = is_numeric($filtros['ubicacion_id']) && (int) $filtros['ubicacion_id'] > 0
            ? (int) $filtros['ubicacion_id']
            : null;

        return Inertia::render('BienesPatrimoniales/Catalogo/Index', [
            'moduloActual' => 'bienes',
            'filtros' => $filtros,
            'metricas' => $this->directorio->metricasGenerales($ubicacionMetrica),
            'bienes' => $this->directorio->listarPaginado($filtros),
            'ubicacionesActivas' => $this->ubicaciones->opcionesActivas(),
            'opcionesEstado' => CatalogosPatrimoniales::opcionesEstado(),
            'opcionesCausalBaja' => CatalogosPatrimoniales::opcionesCausalBaja(),
            'fechaSugeridaHoy' => now()->toDateString(),
            'importacionEtiquetas' => $request->session()->get('importacion_etiquetas'),
        ]);
    }

    public function sugerencias(Request $request): JsonResponse
    {
        $buscar = trim((string) $request->query('q', ''));
        if ($buscar === '') {
            return response()->json(['sugerencias' => []]);
        }

        return response()->json([
            'sugerencias' => $this->directorio->sugerenciasRapidas([
                'buscar' => $buscar,
                'ubicacion_id' => (string) $request->query('ubicacion_id', ''),
                'estado' => (string) $request->query('estado', ''),
                'condicion' => (string) $request->query('condicion', 'todos'),
                'motivo_baja' => (string) $request->query('motivo_baja', ''),
            ], 10),
        ]);
    }

    /**
     * Consulta instantanea antes de registrar manualmente un bien para mostrar la ventana
     * emergente cuando Codigo patrimonial + Correlativo ya existen y ofrecer ir a editarlo.
     */
    public function verificarDuplicado(Request $request): JsonResponse
    {
        $patrimonial = (string) $request->query('codigo_patrimonial', '');
        $correlativo = (string) $request->query('correlativo', '');
        $excluirId = $request->filled('excluir_id') ? (int) $request->query('excluir_id') : null;

        $existente = $this->directorio->buscarPorPatrimonialYCorrelativo($patrimonial, $correlativo, $excluirId);

        return response()->json([
            'existe' => $existente !== null,
            'bien' => $existente,
        ]);
    }

    public function store(GuardarBienRequest $request): RedirectResponse
    {
        $bien = $this->guardarBien->crear($request->validated());

        return redirect()
            ->back()
            ->with('exito', "Bien '{$bien->codigo_patrimonial}-{$bien->correlativo}' registrado correctamente.");
    }

    public function show(Request $request, Bien $bien): JsonResponse|Response
    {
        $ficha = $this->directorio->obtenerFichaCompleta($bien);

        if ($request->wantsJson()) {
            return response()->json(['bien' => $ficha]);
        }

        return Inertia::render('BienesPatrimoniales/Bienes/Show', [
            'moduloActual' => 'bienes',
            'bien' => $ficha,
            'ubicacionesActivas' => $this->ubicaciones->opcionesActivas(),
            'opcionesEstado' => CatalogosPatrimoniales::opcionesEstado(),
            'opcionesCausalBaja' => CatalogosPatrimoniales::opcionesCausalBaja(),
            'fechaSugeridaHoy' => now()->toDateString(),
        ]);
    }

    public function update(GuardarBienRequest $request, Bien $bien): RedirectResponse
    {
        $actualizado = $this->guardarBien->actualizar($bien, $request->validated());

        return redirect()
            ->back()
            ->with('exito', "Bien '{$actualizado->codigo_patrimonial}-{$actualizado->correlativo}' actualizado correctamente.");
    }
}
