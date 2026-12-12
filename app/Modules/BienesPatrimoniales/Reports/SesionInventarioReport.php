<?php

namespace App\Modules\BienesPatrimoniales\Reports;

use App\Modules\BienesPatrimoniales\Services\SesionesInventarioService;
use App\Modules\Shared\Support\PdfTablaRapida;
use Symfony\Component\HttpFoundation\Response;

final class SesionInventarioReport
{
    private const RESULTADOS = [
        'faltante' => ['Faltante', [155, 34, 38], [253, 236, 236]],
        'desubicado' => ['Desubicado', [146, 98, 20], [254, 246, 225]],
        'no_registrado' => ['No registrado', [146, 98, 20], [254, 246, 225]],
        'encontrado' => ['Encontrado', [22, 101, 52], null],
    ];

    /**
     * PDF de una sesión de toma de inventario / supervisión o del comparativo de la Lista acumulada.
     * Usa el generador rápido: una toma del colegio completo tiene miles de filas.
     *
     * @param  array<string, mixed>  $detalle
     * @param  array<string, mixed>  $filtros
     */
    public function descargar(array $detalle, string $nombreArchivo, array $filtros = []): Response
    {
        @set_time_limit(300);

        $servicio = app(SesionesInventarioService::class);
        if ($filtros !== [] && ! isset($detalle['filtros_reporte'])) {
            $detalle = $servicio->filtrarDetalleParaReporte($detalle, $filtros);
        }
        // Orden por prioridad: faltantes, desubicados, no registrados, de baja escaneados, encontrados.
        $detalle = $servicio->prepararParaReporte($detalle);

        $sesion = $detalle['sesion'];
        $resumen = $detalle['resumen'];
        $filtrosReporte = $detalle['filtros_reporte'] ?? [];

        $pdf = new PdfTablaRapida(
            $sesion['tipo_etiqueta'].' · '.$sesion['nombre'],
            ucfirst((string) $sesion['estado']).' · Inicio '.($sesion['iniciada_en'] ?? '—'),
        );
        $pdf->resumen([
            ['etiqueta' => 'Ambiente', 'peso' => 2.6, 'valor' => (string) $sesion['ubicacion_nombre'], 'detalle' => 'Inicio: '.($sesion['iniciada_en'] ?? '—').(! empty($sesion['cerrada_en']) ? ' · Cierre: '.$sesion['cerrada_en'] : '')],
            ['etiqueta' => 'Encontrados', 'valor' => (int) $resumen['encontrados'], 'color' => [22, 101, 52]],
            ['etiqueta' => 'Faltantes', 'valor' => (int) $resumen['faltantes'], 'color' => [155, 34, 38]],
            ['etiqueta' => 'Desubicados', 'valor' => (int) $resumen['desubicados'], 'color' => [146, 98, 20]],
            ['etiqueta' => 'No registrados', 'valor' => (int) $resumen['no_registrados'], 'color' => [146, 98, 20]],
            ['etiqueta' => 'De baja escaneados', 'valor' => (int) ($resumen['escaneados_en_baja'] ?? 0), 'color' => [155, 34, 38]],
        ]);
        if ($filtrosReporte !== []) {
            $pdf->nota('Mostrando '.count($detalle['items']).' registro(s) · '.($filtrosReporte['resultado_etiqueta'] ?? 'Todos los resultados').' · '.($filtrosReporte['conservacion_etiqueta'] ?? 'Todos los estados'));
        }

        $filas = (function () use ($detalle) {
            foreach ($detalle['items'] as $item) {
                [$etiqueta, $color, $fondo] = self::RESULTADOS[$item['resultado']] ?? [$item['resultado'], null, null];
                $enBaja = ! empty($item['en_baja']);
                yield [
                    'celdas' => [
                        $etiqueta,
                        $item['codigo_leido'] ?? null,
                        $item['descripcion'] ?? null,
                        trim(($item['marca'] ?? '').(! empty($item['modelo']) ? "\n".$item['modelo'] : '')),
                        $item['ubicacion_esperada_nombre'] ?? ($item['resultado'] === 'no_registrado' ? 'No aplica' : null),
                        $item['estado_bien'] ?? null,
                        $enBaja ? 'Sí' : 'No',
                    ],
                    'color' => $color,
                    'fondo' => $fondo ?? ($enBaja && $item['resultado'] === 'encontrado' ? [243, 240, 255] : null),
                ];
            }
        })();

        $pdf->tabla([
            ['titulo' => 'Resultado', 'ancho' => 10],
            ['titulo' => 'Código de barras', 'ancho' => 12, 'mono' => true],
            ['titulo' => 'Descripción del bien', 'ancho' => 33],
            ['titulo' => 'Marca / Modelo', 'ancho' => 15],
            ['titulo' => 'Ubicación registrada', 'ancho' => 18],
            ['titulo' => 'Estado', 'ancho' => 6, 'alinear' => 'C'],
            ['titulo' => 'De baja', 'ancho' => 6, 'alinear' => 'C'],
        ], $filas, 'No hay registros para los filtros seleccionados.');

        return $pdf->descargar($nombreArchivo);
    }
}
