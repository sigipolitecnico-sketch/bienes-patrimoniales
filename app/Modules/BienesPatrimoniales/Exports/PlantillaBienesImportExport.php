<?php

namespace App\Modules\BienesPatrimoniales\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

final class PlantillaBienesImportExport extends StringValueBinder implements FromArray, WithCustomValueBinder, WithHeadings, WithTitle
{
    public function title(): string
    {
        return 'Plantilla_Bienes';
    }

    /**
     * Orden estricto oficial de las 14 columnas patrimoniales SBN/UGEL.
     *
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Código patrimonial',
            'Correlativo',
            'Código Margesí',
            'Descripción',
            'Marca',
            'Modelo',
            'Color',
            'Serie',
            'Estado',
            'Fecha de registro',
            'Ubicación',
            'DOC baja',
            'Fecha de baja',
            'Motivo de baja',
        ];
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        return [
            [
                '74089950',
                '0001',
                'UGEL-04-001250',
                'Computadora de escritorio Core i5',
                'HP',
                'ProDesk 400 G7',
                'Negro',
                'MXL20499A1',
                'B',
                '15/03/2025',
                'Aula de Innovación Pedagógica 1',
                '',
                '',
                '',
            ],
            [
                '67221100',
                '0045',
                '',
                'Sierra circular de banco 10 pulgadas',
                'Bosch',
                'GTS 10 J',
                'Azul',
                'BSC882104',
                'R',
                '10/05/2024',
                'Taller de Carpintería',
                '',
                '',
                '',
            ],
            [
                '74643745',
                '0012',
                'UGEL-04-000811',
                'Silla fija de madera y metal',
                'Nacional',
                'Escolar',
                'Marrón',
                '',
                'Y',
                '20/03/2018',
                'Almacén General de Bienes',
                'RD-0145-2026',
                '18/11/2026',
                'Y',
            ],
        ];
    }
}
