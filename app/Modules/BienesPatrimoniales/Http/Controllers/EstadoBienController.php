<?php

namespace App\Modules\BienesPatrimoniales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\BienesPatrimoniales\Http\Requests\DarBajaBienRequest;
use App\Modules\BienesPatrimoniales\Http\Requests\DarBajaLoteBienesRequest;
use App\Modules\BienesPatrimoniales\Http\Requests\ReactivarBienRequest;
use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Services\BajaYReactivacionBienService;
use App\Modules\BienesPatrimoniales\Services\DirectorioBienesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

final class EstadoBienController extends Controller
{
    public function __construct(
        private readonly BajaYReactivacionBienService $bajaReactivacion,
        private readonly DirectorioBienesService $directorio,
    ) {}

    public function baja(DarBajaBienRequest $request, Bien $bien): JsonResponse|RedirectResponse
    {
        $datos = $request->validated();

        $actualizado = $this->bajaReactivacion->darDeBaja(
            bien: $bien,
            docBaja: $datos['doc_baja'],
            fechaBaja: $datos['fecha_baja'],
            motivoBaja: $datos['motivo_baja'],
            notaAdicional: $datos['nota'] ?? null,
        );

        if ($request->wantsJson()) {
            return response()->json([
                'mensaje' => "Bien '{$actualizado->codigo_patrimonial}-{$actualizado->correlativo}' dado de baja correctamente.",
                'bien' => $this->directorio->obtenerFichaCompleta($actualizado),
            ]);
        }

        return redirect()
            ->back()
            ->with('exito', "Bien '{$actualizado->codigo_patrimonial}-{$actualizado->correlativo}' dado de baja correctamente.");
    }

    public function bajaLote(DarBajaLoteBienesRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        $procesados = $this->bajaReactivacion->darDeBajaEnLote(
            bienIds: $datos['bien_ids'],
            docBaja: $datos['doc_baja'],
            fechaBaja: $datos['fecha_baja'],
            motivoBaja: $datos['motivo_baja'],
            notaAdicional: $datos['nota'] ?? null,
        );

        return redirect()
            ->back()
            ->with('exito', "Baja en lote aplicada a {$procesados} bien(es) patrimonial(es).");
    }

    public function reactivar(ReactivarBienRequest $request, Bien $bien): RedirectResponse
    {
        $datos = $request->validated();

        $this->bajaReactivacion->reactivar(
            bien: $bien,
            nuevoEstado: isset($datos['estado']) ? (string) $datos['estado'] : null,
            ubicacionId: isset($datos['ubicacion_id']) ? (int) $datos['ubicacion_id'] : null,
            motivo: $datos['motivo'] ?? null,
        );

        return redirect()
            ->back()
            ->with('exito', "Bien '{$bien->codigo_patrimonial}-{$bien->correlativo}' reactivado como activo.");
    }
}
