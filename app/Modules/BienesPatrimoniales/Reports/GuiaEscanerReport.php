<?php

namespace App\Modules\BienesPatrimoniales\Reports;

use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

final class GuiaEscanerReport
{
    /**
     * Genera el Manual PDF A4 listo para archivar o plastificar en la oficina de Bienes Patrimoniales.
     *
     * @param  list<array<string, mixed>>  $secciones
     */
    public function descargar(array $secciones, string $nombreArchivo = 'manual_escaner_d0580_sigi.pdf'): Response
    {
        $pdf = Pdf::loadView('bienes_patrimoniales::pdf.guia_escaner', [
            'secciones' => $secciones,
            'generadoEn' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download($nombreArchivo);
    }
}
