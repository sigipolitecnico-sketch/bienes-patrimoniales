<?php

namespace App\Modules\BienesPatrimoniales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\BienesPatrimoniales\Reports\GuiaEscanerReport;
use App\Modules\BienesPatrimoniales\Services\CatalogoGuiaEscanerService;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final class GuiaEscanerController extends Controller
{
    public function __construct(
        private readonly CatalogoGuiaEscanerService $catalogoGuia,
        private readonly GuiaEscanerReport $reportePdf,
    ) {}

    public function index(): Response
    {
        return Inertia::render('BienesPatrimoniales/GuiaEscaner/Index', [
            'moduloActual' => 'bienes',
            'secciones' => $this->catalogoGuia->obtenerSecciones(incluirDataUri: false),
        ]);
    }

    public function descargarPdf(): SymfonyResponse
    {
        $secciones = $this->catalogoGuia->obtenerSecciones(incluirDataUri: true);

        return $this->reportePdf->descargar($secciones, 'manual_escaner_d0580_sigi.pdf');
    }
}
