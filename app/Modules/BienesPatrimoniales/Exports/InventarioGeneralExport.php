<?php

namespace App\Modules\BienesPatrimoniales\Exports;

use App\Modules\Shared\Support\XlsxRapido;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Excel del inventario general. Se escribe fila por fila con XlsxRapido: el inventario es
 * acumulativo y con PhpSpreadsheet 60 000 bienes pasaban de 750 MB de memoria.
 */
final class InventarioGeneralExport
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function __construct(
        private readonly array $datos,
    ) {
        @set_time_limit(300);
    }

    public function descargar(string $nombreArchivo): BinaryFileResponse
    {
        $excel = (new XlsxRapido('Inventario_Patrimonial'))
            ->anchos([16, 11, 15, 48, 14, 14, 12, 16, 8, 14, 34, 16, 13, 14])
            ->congelarHasta(5)
            ->filtro(4, 14);

        // Ojo: no usar la clave del generador como número de fila (yield from reinicia las claves).
        $numero = 0;
        foreach ($this->filas() as $fila) {
            $numero++;
            $excel->fila($fila, match ($numero) {
                1 => ['negrita' => true, 'tamano' => 13],
                4 => ['negrita' => true, 'color' => 'FFFFFF', 'fondo' => '7A1F2B'],
                default => [],
            });
        }

        return $excel->descargar($nombreArchivo);
    }

    /**
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        return iterator_to_array($this->filas(), false);
    }

    /**
     * Exporta el inventario respetando exactamente el orden oficial de las 14 columnas SBN/UGEL
     * para que el mismo archivo exportado pueda editarse y reimportarse en la actualizacion anual.
     *
     * @return \Generator<int, list<string>>
     */
    private function filas(): \Generator
    {
        $criterio = (string) ($this->datos['criterio_etiqueta'] ?? $this->datos['condicion_etiqueta'] ?? 'Todos');
        $ambiente = (string) ($this->datos['ubicacion_filtro'] ?? 'Todos los ambientes institucionales');
        $busqueda = ! empty($this->datos['buscar_filtro']) ? (string) $this->datos['buscar_filtro'] : 'Sin filtro de texto';
        $generado = (string) ($this->datos['generado_en'] ?? '');
        $resumen = $this->datos['resumen'] ?? [];

        yield from [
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
            yield [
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
    }
}
