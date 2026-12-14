<?php

namespace App\Modules\BienesPatrimoniales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\BienesPatrimoniales\Exports\SesionInventarioExport;
use App\Modules\BienesPatrimoniales\Http\Requests\EdicionRapidaBienRequest;
use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Reports\SesionInventarioReport;
use App\Modules\BienesPatrimoniales\Services\CatalogoUbicacionesService;
use App\Modules\BienesPatrimoniales\Services\DirectorioBienesService;
use App\Modules\BienesPatrimoniales\Services\EtiquetasCode128Service;
use App\Modules\BienesPatrimoniales\Services\GuardarBienService;
use App\Modules\BienesPatrimoniales\Services\SesionesInventarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final class EscanerBienesController extends Controller
{
    public function __construct(
        private readonly DirectorioBienesService $directorio,
        private readonly CatalogoUbicacionesService $ubicaciones,
        private readonly GuardarBienService $guardarBien,
        private readonly SesionesInventarioService $sesionesInventario,
        private readonly SesionInventarioReport $reporteSesionPdf,
        private readonly EtiquetasCode128Service $etiquetasService,
    ) {}

    public function index(Request $request): Response
    {
        $codigoInicial = trim((string) $request->query('codigo', ''));
        $modoInicial = trim((string) $request->query('modo', ''));
        $bienInicial = $codigoInicial !== '' ? $this->directorio->buscarPorCodigoEscaneado($codigoInicial) : null;

        $muestrasCatalogo = Bien::query()
            ->where('en_baja', false)
            ->orderBy('id')
            ->limit(2)
            ->get(['codigo_unico', 'descripcion']);

        $etiquetasPrueba = [
            [
                'codigo_unico' => 'SIGI-TEST-OK',
                'descripcion' => 'Etiqueta oficial de diagnóstico para confirmar conexión del escáner',
                'es_diagnostico' => true,
                'barcode_data_uri' => $this->etiquetasService->generarDataUriIndividual('SIGI-TEST-OK'),
            ],
        ];

        foreach ($muestrasCatalogo as $muestra) {
            $etiquetasPrueba[] = [
                'codigo_unico' => (string) $muestra->codigo_unico,
                'descripcion' => (string) $muestra->descripcion,
                'es_diagnostico' => false,
                'barcode_data_uri' => $this->etiquetasService->generarDataUriIndividual((string) $muestra->codigo_unico),
            ];
        }

        return Inertia::render('BienesPatrimoniales/Escaner/Index', [
            'moduloActual' => 'bienes',
            'modoInicial' => in_array($modoInicial, ['consulta', 'acumulado', 'verificar'], true) ? $modoInicial : null,
            'codigoInicial' => $codigoInicial !== '' ? $codigoInicial : null,
            'bienInicial' => $bienInicial,
            'ubicacionesActivas' => $this->ubicaciones->opcionesActivas(),
            'fechaSugeridaHoy' => now()->toDateString(),
            'etiquetasPrueba' => $etiquetasPrueba,
        ]);
    }

    public function consultarCodigo(Request $request): JsonResponse
    {
        $codigo = trim((string) $request->query('codigo', ''));
        $ficha = $this->directorio->buscarPorCodigoEscaneado($codigo);

        return response()->json([
            'encontrado' => $ficha !== null,
            'codigo_buscado' => $codigo,
            'bien' => $ficha,
        ]);
    }

    public function edicionRapida(EdicionRapidaBienRequest $request, Bien $bien): JsonResponse|RedirectResponse
    {
        $actualizado = $this->guardarBien->actualizar($bien, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'mensaje' => "Bien '{$actualizado->codigo_unico}' actualizado.",
                'bien' => $this->directorio->obtenerFichaCompleta($actualizado),
            ]);
        }

        return redirect()
            ->back()
            ->with('exito', "Ficha rápida de '{$actualizado->codigo_unico}' actualizada.");
    }

    public function exportarComparativoExcel(Request $request): BinaryFileResponse
    {
        // El inventario es acumulativo: con decenas de miles de bienes esto pasa de 30 s.
        @set_time_limit(300);

        $detalle = $this->construirComparativo($request);

        return (new SesionInventarioExport($detalle))->descargar('supervision_escaner_'.now()->format('Ymd_His').'.xlsx');
    }

    public function exportarComparativoPdf(Request $request): SymfonyResponse
    {
        // El inventario es acumulativo: con decenas de miles de bienes esto pasa de 30 s.
        @set_time_limit(300);

        $detalle = $this->construirComparativo($request);

        return $this->reporteSesionPdf->descargar(
            $detalle,
            'supervision_escaner_'.now()->format('Ymd_His').'.pdf',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function construirComparativo(Request $request): array
    {
        $codigosParam = $request->input('codigos', []);
        if (is_string($codigosParam)) {
            $codigos = preg_split('/[,;\n|]+/', $codigosParam) ?: [];
        } elseif (is_array($codigosParam)) {
            $codigos = array_map('strval', $codigosParam);
        } else {
            $codigos = [];
        }

        $ubicacionId = is_numeric($request->input('ubicacion_id')) && (int) $request->input('ubicacion_id') > 0
            ? (int) $request->input('ubicacion_id')
            : null;

        $detalle = $this->sesionesInventario->compararLoteEscaneado($codigos, $ubicacionId);

        return $this->sesionesInventario->filtrarDetalleParaReporte($detalle, [
            'resultado' => (string) $request->query('resultado', 'todos'),
            'conservacion' => (string) $request->query('conservacion', 'todos'),
        ]);
    }
}
