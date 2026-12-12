<?php

namespace App\Modules\BienesPatrimoniales\Exports;

use App\Modules\BienesPatrimoniales\Services\SesionesInventarioService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Excel de sesiones de inventario y del comparativo de la Lista acumulada del escáner.
 * Incluye un resumen arriba, una columna "Observación" que explica cada fila y la tabla con
 * filtros automáticos, encabezado fijo y colores por resultado.
 */
final class SesionInventarioExport implements FromArray, WithColumnWidths, WithEvents, WithTitle
{
    private const FILA_ENCABEZADO = 9;

    /**
     * @var array<string, mixed>
     */
    private readonly array $detalle;

    /**
     * @param  array<string, mixed>  $detalle
     * @param  array<string, mixed>  $filtros
     */
    public function __construct(array $detalle, array $filtros = [])
    {
        // Miles de filas: dar margen de tiempo (el límite por defecto es 30 s).
        @set_time_limit(300);
        $servicio = app(SesionesInventarioService::class);
        if ($filtros !== [] && ! isset($detalle['filtros_reporte'])) {
            $detalle = $servicio->filtrarDetalleParaReporte($detalle, $filtros);
        }
        $this->detalle = $servicio->prepararParaReporte($detalle);
    }

    public function title(): string
    {
        $id = $this->detalle['sesion']['id'] ?? 0;

        return $id > 0 ? "Sesion_Inv_{$id}" : 'Comparativo_Escaner';
    }

    /**
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        $etiquetasResultado = [
            'encontrado' => 'Encontrado',
            'faltante' => 'Faltante',
            'desubicado' => 'Desubicado',
            'no_registrado' => 'No registrado',
        ];

        $sesion = $this->detalle['sesion'] ?? [];
        $resumen = $this->detalle['resumen'] ?? [];
        $filtrosReporte = $this->detalle['filtros_reporte'] ?? [];

        $filas = [
            ['BIENES PATRIMONIALES · '.mb_strtoupper((string) ($sesion['tipo_etiqueta'] ?? 'Sesión de inventario')).' — '.(string) ($sesion['nombre'] ?? '')],
            ['Ambiente de referencia', (string) ($sesion['ubicacion_nombre'] ?? '—'), '', 'Generado', now()->format('d/m/Y H:i')],
            ['Filtro aplicado', ($filtrosReporte['resultado_etiqueta'] ?? 'Todos los resultados').' · '.($filtrosReporte['conservacion_etiqueta'] ?? 'Todos los estados')],
            [],
            ['RESUMEN', 'Encontrados', 'Faltantes', 'Desubicados', 'No registrados', 'De baja escaneados', 'Total'],
            [
                '',
                (int) ($resumen['encontrados'] ?? 0),
                (int) ($resumen['faltantes'] ?? 0),
                (int) ($resumen['desubicados'] ?? 0),
                (int) ($resumen['no_registrados'] ?? 0),
                (int) ($resumen['escaneados_en_baja'] ?? 0),
                count($this->detalle['items'] ?? []),
            ],
            [! empty($sesion['observacion']) ? (string) $sesion['observacion'] : ''],
            [],
            ['Resultado', 'Código de barras', 'Cód. patrimonial', 'Descripción', 'Marca', 'Modelo', 'Serie', 'Ubicación registrada', 'Estado', 'En baja', 'Observación', 'Escaneado el'],
        ];

        foreach ($this->detalle['items'] ?? [] as $item) {
            $resultado = (string) ($item['resultado'] ?? '');
            $filas[] = [
                $etiquetasResultado[$resultado] ?? $resultado,
                (string) ($item['codigo_leido'] ?? ''),
                (string) ($item['codigo_patrimonial'] ?? ''),
                $item['descripcion'] ?? '',
                $item['marca'] ?? '',
                $item['modelo'] ?? '',
                $item['serie'] ?? '',
                $item['ubicacion_esperada_nombre'] ?? ($resultado === 'no_registrado' ? 'No aplica' : 'Sin ubicación'),
                $item['estado_bien'] ?? '—',
                ! empty($item['en_baja']) ? 'Sí' : 'No',
                $item['observacion'] ?? '',
                $item['escaneado_en'] ?? '—',
            ];
        }

        return $filas;
    }

    /**
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        return ['A' => 15, 'B' => 17, 'C' => 15, 'D' => 42, 'E' => 14, 'F' => 14, 'G' => 14, 'H' => 28, 'I' => 14, 'J' => 9, 'K' => 55, 'L' => 18];
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $hoja = $event->sheet->getDelegate();
                $ultimaFila = self::FILA_ENCABEZADO + count($this->detalle['items'] ?? []);
                $primeraDato = self::FILA_ENCABEZADO + 1;
                $encabezado = 'A'.self::FILA_ENCABEZADO.':L'.self::FILA_ENCABEZADO;

                $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(13);
                $hoja->getStyle('A2:A3')->getFont()->setBold(true);
                $hoja->getStyle('D2')->getFont()->setBold(true);
                $hoja->getStyle('A5:G5')->getFont()->setBold(true);
                $hoja->getStyle('A5:G5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F0EC');
                $hoja->getStyle('B6:G6')->getFont()->setBold(true)->setSize(12);
                $hoja->getStyle('A7')->getFont()->setItalic(true);

                $hoja->getStyle($encabezado)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                $hoja->getStyle($encabezado)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('7A1F2B');
                $hoja->freezePane('A'.$primeraDato);
                $hoja->setAutoFilter('A'.self::FILA_ENCABEZADO.':L'.max(self::FILA_ENCABEZADO, $ultimaFila));

                if ($ultimaFila < $primeraDato) {
                    return;
                }

                $hoja->getStyle('B'.$primeraDato.':C'.$ultimaFila)->getNumberFormat()->setFormatCode('@');
                $hoja->getStyle('K'.$primeraDato.':K'.$ultimaFila)->getAlignment()->setWrapText(true);

                // Colores por bloques contiguos (las filas ya vienen ordenadas por resultado):
                // pintar fila por fila era lo que hacía tardar el Excel con miles de registros.
                $colorDe = function (array $item): ?string {
                    $resultado = (string) ($item['resultado'] ?? '');

                    return match (true) {
                        $resultado === 'faltante' => 'FDE2E2',
                        in_array($resultado, ['desubicado', 'no_registrado'], true) => 'FEF3C7',
                        $resultado === 'encontrado' && ! empty($item['en_baja']) => 'EDE9FE',
                        default => null,
                    };
                };
                $inicio = $primeraDato;
                $colorActual = null;
                $fila = $primeraDato;
                foreach ($this->detalle['items'] ?? [] as $item) {
                    $color = $colorDe($item);
                    if ($color !== $colorActual) {
                        if ($colorActual !== null && $fila > $inicio) {
                            $hoja->getStyle('A'.$inicio.':L'.($fila - 1))->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($colorActual);
                        }
                        $inicio = $fila;
                        $colorActual = $color;
                    }
                    $fila++;
                }
                if ($colorActual !== null && $fila > $inicio) {
                    $hoja->getStyle('A'.$inicio.':L'.($fila - 1))->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($colorActual);
                }
            },
        ];
    }
}
