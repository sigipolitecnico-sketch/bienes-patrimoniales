<?php

namespace App\Modules\BienesPatrimoniales\Exports;

use App\Modules\BienesPatrimoniales\Services\SesionesInventarioService;
use App\Modules\Shared\Support\XlsxRapido;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Excel de sesiones de inventario y del comparativo de la Lista acumulada del escáner.
 * Incluye un resumen arriba, una columna "Observación" que explica cada fila y la tabla con
 * filtros automáticos, encabezado fijo y colores por resultado.
 */
final class SesionInventarioExport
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
     * Escribe el Excel fila por fila con XlsxRapido (con PhpSpreadsheet, 60 000 items usaban 1 GB).
     */
    public function descargar(string $nombreArchivo): BinaryFileResponse
    {
        $excel = (new XlsxRapido($this->title()))
            ->anchos([15, 17, 15, 42, 14, 14, 14, 28, 14, 9, 55, 18])
            ->congelarHasta(self::FILA_ENCABEZADO + 1)
            ->filtro(self::FILA_ENCABEZADO, 12);

        $items = array_values($this->detalle['items'] ?? []);
        foreach ($this->array() as $i => $fila) {
            $numero = $i + 1;
            $opciones = match (true) {
                $numero === 1 => ['negrita' => true, 'tamano' => 13],
                in_array($numero, [2, 3], true) => ['negrita' => true],
                $numero === 5 => ['negrita' => true, 'fondo' => 'F1F0EC'],
                $numero === 6 => ['negrita' => true, 'tamano' => 12],
                $numero === 7 => ['cursiva' => true],
                $numero === self::FILA_ENCABEZADO => ['negrita' => true, 'color' => 'FFFFFF', 'fondo' => '7A1F2B'],
                $numero > self::FILA_ENCABEZADO => ['fondo' => self::colorDe($items[$numero - self::FILA_ENCABEZADO - 1] ?? []), 'ajustar' => [10]],
                default => [],
            };
            $excel->fila($fila, $opciones);
        }

        return $excel->descargar($nombreArchivo);
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private static function colorDe(array $item): ?string
    {
        $resultado = (string) ($item['resultado'] ?? '');

        return match (true) {
            $resultado === 'faltante' => 'FDE2E2',
            in_array($resultado, ['desubicado', 'no_registrado'], true) => 'FEF3C7',
            $resultado === 'encontrado' && ! empty($item['en_baja']) => 'EDE9FE',
            default => null,
        };
    }
}
