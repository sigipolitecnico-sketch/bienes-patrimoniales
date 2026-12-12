<?php

namespace App\Modules\BienesPatrimoniales\Reports;

use App\Modules\Shared\Support\PdfTablaRapida;
use Symfony\Component\HttpFoundation\Response;

final class InventarioGeneralReport
{
    /**
     * PDF del catálogo patrimonial (todos, activos o de baja). Usa el generador rápido para que
     * funcione con el catálogo completo del colegio (miles de bienes) en pocos segundos.
     * El estado y el motivo de baja se imprimen solo con su letra.
     *
     * @param  array<string, mixed>  $datos
     */
    public function descargar(array $datos, string $nombreArchivo = 'inventario_bienes_sigi.pdf'): Response
    {
        @set_time_limit(300);

        $criterio = (string) ($datos['criterio_etiqueta'] ?? $datos['condicion_etiqueta'] ?? 'Todos');
        $pdf = new PdfTablaRapida('Inventario de Bienes Patrimoniales', 'Emitido el '.($datos['generado_en'] ?? now()->format('d/m/Y H:i')));

        $resumen = $datos['resumen'] ?? [];
        $pdf->resumen([
            ['etiqueta' => 'Total en el reporte', 'valor' => (int) ($resumen['total'] ?? 0)],
            ['etiqueta' => 'Activos', 'valor' => (int) ($resumen['activos'] ?? ((int) ($resumen['total'] ?? 0) - (int) ($resumen['en_baja'] ?? 0))), 'color' => [22, 101, 52]],
            ['etiqueta' => 'Bajas', 'valor' => (int) ($resumen['en_baja'] ?? 0), 'color' => [155, 34, 38]],
        ]);
        $pdf->nota('Filtros: '.$criterio.(! empty($datos['buscar_filtro']) ? ' · Búsqueda: "'.$datos['buscar_filtro'].'"' : ''));

        $filas = (function () use ($datos) {
            foreach ($datos['bienes'] ?? [] as $bien) {
                $enBaja = ! empty($bien['en_baja']);
                yield [
                    'celdas' => [
                        $bien['codigo_patrimonial'].'-'.$bien['correlativo'],
                        $bien['codigo_margesi'] ?? null,
                        $bien['descripcion'] ?? null,
                        trim(($bien['marca'] ?? '').(! empty($bien['modelo']) ? "\n".$bien['modelo'] : '')),
                        trim(($bien['color'] ?? '').(! empty($bien['serie']) ? "\n".$bien['serie'] : '')),
                        $bien['estado'] ?? null,
                        $bien['fecha_registro_legible'] ?? null,
                        $bien['ubicacion_nombre'] ?? null,
                        $enBaja
                            ? trim(($bien['doc_baja'] ?? '')."\n".($bien['fecha_baja_legible'] ?? '').' · '.($bien['motivo_baja'] ?? ''))
                            : 'Activo',
                    ],
                    'fondo' => $enBaja ? [253, 242, 242] : null,
                ];
            }
        })();

        $pdf->tabla([
            ['titulo' => 'Patrimonial-Corr.', 'ancho' => 12, 'mono' => true],
            ['titulo' => 'Margesí', 'ancho' => 10, 'mono' => true],
            ['titulo' => 'Descripción', 'ancho' => 25],
            ['titulo' => 'Marca / Modelo', 'ancho' => 12],
            ['titulo' => 'Color / Serie', 'ancho' => 11],
            ['titulo' => 'Estado', 'ancho' => 5.5, 'alinear' => 'C'],
            ['titulo' => 'F. Registro', 'ancho' => 7.5],
            ['titulo' => 'Ubicación', 'ancho' => 13],
            ['titulo' => 'Baja', 'ancho' => 11],
        ], $filas, 'No existen bienes que coincidan con los filtros seleccionados.');

        return $pdf->descargar($nombreArchivo);
    }
}
