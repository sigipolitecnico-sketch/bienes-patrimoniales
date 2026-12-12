<?php

namespace App\Modules\BienesPatrimoniales\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

final class InventarioGeneralExport extends StringValueBinder implements FromArray, WithCustomValueBinder, WithTitle
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function __construct(
        private readonly array $datos,
    ) {
        @set_time_limit(300);
    }

    public function title(): string
    {
        return 'Inventario_Patrimonial';
    }

    /**
     * Exporta el inventario respetando exactamente el orden oficial de las 14 columnas SBN/UGEL
     * para que el mismo archivo exportado pueda editarse y reimportarse en la actualizacion anual.
     *
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        $criterio = (string) ($this->datos['criterio_etiqueta'] ?? $this->datos['condicion_etiqueta'] ?? 'Todos');
        $ambiente = (string) ($this->datos['ubicacion_filtro'] ?? 'Todos los ambientes institucionales');
        $busqueda = ! empty($this->datos['buscar_filtro']) ? (string) $this->datos['buscar_filtro'] : 'Sin filtro de texto';
        $generado = (string) ($this->datos['generado_en'] ?? '');
        $resumen = $this->datos['resumen'] ?? [];

        $filas = [
            ['BIENES PATRIMONIALES · I.E. POLITÉCNICO RAFAEL SANTIAGO LOAYZA GUEVARA — INVENTARIO'],
            [
                'Criterio:',
                $criterio,
                'Ambiente:',
                $ambiente,
                'Búsqueda:',
                $busqueda,
                'Generado:',
                $generado,
                'Total registros:',
                (string) ((int) ($resumen['total'] ?? 0)),
            ],
            [],
            [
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
            ],
        ];

        foreach ($this->datos['bienes'] ?? [] as $bien) {
            $filas[] = [
                (string) ($bien['codigo_patrimonial'] ?? ''),
                (string) ($bien['correlativo'] ?? ''),
                (string) ($bien['codigo_margesi'] ?? ''),
                (string) ($bien['descripcion'] ?? ''),
                (string) ($bien['marca'] ?? ''),
                (string) ($bien['modelo'] ?? ''),
                (string) ($bien['color'] ?? ''),
                (string) ($bien['serie'] ?? ''),
                (string) ($bien['estado'] ?? 'B'),
                (string) ($bien['fecha_registro_legible'] ?? ''),
                (string) ($bien['ubicacion_nombre'] ?? ''),
                (string) ($bien['doc_baja'] ?? ''),
                (string) ($bien['fecha_baja_legible'] ?? ''),
                (string) ($bien['motivo_baja'] ?? ''),
            ];
        }

        return $filas;
    }
}
