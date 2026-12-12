<?php

namespace App\Modules\BienesPatrimoniales\Reports;

use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

final class EtiquetasCode128Report
{
    /**
     * Genera el PDF A4 vertical en formato fijo unico de 5 columnas x 10 filas (50 etiquetas por hoja,
     * 38.5 mm x 25.5 mm cada una, tamano constante sin importar la cantidad seleccionada).
     *
     * @param  list<array<string, mixed>>  $etiquetas
     */
    public function descargar(
        array $etiquetas,
        string $nombreArchivo = 'etiquetas_code128_sigi.pdf',
    ): Response {
        $pdf = Pdf::loadView('bienes_patrimoniales::pdf.etiquetas', [
            'etiquetas' => $etiquetas,
        ])->setPaper('a4', 'portrait');

        return $pdf->download($nombreArchivo);
    }
}
