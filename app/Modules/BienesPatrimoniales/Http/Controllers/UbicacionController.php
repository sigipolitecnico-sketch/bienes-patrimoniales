<?php

namespace App\Modules\BienesPatrimoniales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\BienesPatrimoniales\Http\Requests\CambiarVigenciaUbicacionRequest;
use App\Modules\BienesPatrimoniales\Http\Requests\GuardarUbicacionRequest;
use App\Modules\BienesPatrimoniales\Models\Ubicacion;
use App\Modules\BienesPatrimoniales\Services\CatalogoUbicacionesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class UbicacionController extends Controller
{
    public function __construct(
        private readonly CatalogoUbicacionesService $catalogo,
    ) {}

    public function index(Request $request): Response
    {
        $buscar = (string) $request->query('buscar', '');
        $estado = (string) $request->query('estado', 'todas');

        return Inertia::render('BienesPatrimoniales/Ubicaciones/Index', [
            'moduloActual' => 'bienes',
            'filtros' => [
                'buscar' => $buscar,
                'estado' => $estado,
            ],
            'ubicaciones' => $this->catalogo->listar($buscar, $estado),
        ]);
    }

    public function store(GuardarUbicacionRequest $request): RedirectResponse
    {
        $ubicacion = $this->catalogo->crear($request->validated());

        return redirect()
            ->back()
            ->with('exito', "Ambiente '{$ubicacion->nombre}' registrado correctamente.");
    }

    public function update(GuardarUbicacionRequest $request, Ubicacion $ubicacion): RedirectResponse
    {
        $actualizada = $this->catalogo->actualizar($ubicacion, $request->validated());

        return redirect()
            ->back()
            ->with('exito', "Ambiente '{$actualizada->nombre}' actualizado correctamente.");
    }

    public function vigencia(CambiarVigenciaUbicacionRequest $request, Ubicacion $ubicacion): RedirectResponse
    {
        $activo = (bool) $request->validated('activo');
        $this->catalogo->cambiarVigencia($ubicacion, $activo);

        $verbo = $activo ? 'reactivado' : 'desactivado';

        return redirect()
            ->back()
            ->with('exito', "Ambiente '{$ubicacion->nombre}' {$verbo} correctamente.");
    }
}
