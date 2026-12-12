<?php

namespace App\Modules\BienesPatrimoniales\Imports;

use App\Modules\Shared\Support\FiltroRangoExcel;
use App\Modules\Shared\Support\LectorHojaExcel;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithReadFilter;
use Maatwebsite\Excel\Events\BeforeSheet;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

final class BienesExcelImport implements Import, WithEvents, WithMultipleSheets, WithReadFilter
{
    private const MAX_FILAS = 20000;

    private const MAX_COLUMNAS = 52;

    /**
     * Nombres normalizados de encabezados conocidos para detectar automáticamente la fila de títulos.
     *
     * @var list<string>
     */
    private const ENCABEZADOS_CONOCIDOS = [
        'codigo_patrimonial',
        'patrimonial',
        'cod_patrimonial',
        'codigo_sbn',
        'sbn',
        'codigo_margesi',
        'margesi',
        'cod_margesi',
        'codigo_ugel',
        'codigo_unico',
        'codigo',
        'cod_unico',
        'etiqueta',
        'barcode',
        'cus',
        'correlativo',
        'nro_correlativo',
        'cod_cus',
        'codigo_cus',
        'descripcion',
        'denominacion',
        'bien',
        'nombre_bien',
        'detalle',
        'marca',
        'modelo',
        'color',
        'serie',
        'nro_serie',
        'numero_serie',
        'estado',
        'estado_conservacion',
        'conservacion',
        'fecha_registro',
        'fecha_de_registro',
        'fecha_entrada',
        'fecha_reg',
        'fecha_ingreso',
        'fecha_alta',
        'ingreso',
        'ubicacion',
        'ambiente',
        'aula',
        'oficina',
        'taller',
        'area',
        'doc_baja',
        'documento_baja',
        'resolucion_baja',
        'nro_resolucion_baja',
        'en_baja',
        'baja',
        'dado_de_baja',
        'fecha_baja',
        'fecha_de_baja',
        'motivo_baja',
        'motivo_de_baja',
        'causal_baja',
        'causal_de_baja',
        'medidas',
        'otros_detalles',
        'doc_sust',
        'valor_adqui',
        'condicion',
    ];

    /**
     * @var list<array{fila: int, valores: array<string, mixed>}>
     */
    private array $filas = [];

    private int $filaEncabezados = 1;

    /**
     * @var list<string>
     */
    private array $encabezadosDetectados = [];

    private bool $procesado = false;

    /**
     * @return array<int, self>
     */
    public function sheets(): array
    {
        return [0 => $this];
    }

    public function readFilter(): IReadFilter
    {
        return new FiltroRangoExcel(self::MAX_FILAS, self::MAX_COLUMNAS);
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            BeforeSheet::class => function (BeforeSheet $event): void {
                if ($this->procesado) {
                    return;
                }
                $this->procesado = true;
                $this->procesarHoja($event->sheet->getDelegate());
            },
        ];
    }

    private function procesarHoja(Worksheet $hoja): void
    {
        $filasCrudas = LectorHojaExcel::extraerFilasConIndice($hoja, self::MAX_COLUMNAS, self::MAX_FILAS);
        if ($filasCrudas === []) {
            return;
        }

        // Escanear hasta las primeras 15 filas para localizar la fila real de encabezados
        $indiceEncabezado = null;
        $mejorPuntaje = 0;
        $primerIndiceConContenido = null;

        foreach ($filasCrudas as $i => $celdas) {
            if ($i >= 15) {
                break;
            }
            if (! $this->filaTieneContenido($celdas)) {
                continue;
            }

            if ($primerIndiceConContenido === null) {
                $primerIndiceConContenido = $i;
            }

            $puntaje = 0;
            $vistosEnFila = [];
            foreach ($celdas as $celda) {
                $clave = self::normalizarEncabezado($celda);
                if ($clave !== '' && ! isset($vistosEnFila[$clave]) && in_array($clave, self::ENCABEZADOS_CONOCIDOS, true)) {
                    $vistosEnFila[$clave] = true;
                    $puntaje++;
                }
            }

            if ($puntaje > $mejorPuntaje) {
                $mejorPuntaje = $puntaje;
                $indiceEncabezado = $i;
            }
        }

        if ($indiceEncabezado === null || $mejorPuntaje < 2) {
            $indiceEncabezado = $primerIndiceConContenido ?? 0;
        }

        $this->filaEncabezados = $indiceEncabezado + 1;

        $mapaColumnas = [];
        foreach ($filasCrudas[$indiceEncabezado] ?? [] as $colIdx => $celdaTitulo) {
            $clave = self::normalizarEncabezado($celdaTitulo);
            if ($clave === '') {
                continue;
            }
            if (in_array($clave, $mapaColumnas, true)) {
                $mapaColumnas[$colIdx] = "{$clave}_{$colIdx}";
            } else {
                $mapaColumnas[$colIdx] = $clave;
            }
        }

        $this->encabezadosDetectados = array_values($mapaColumnas);

        foreach ($filasCrudas as $i => $celdas) {
            if ($i <= $indiceEncabezado) {
                continue;
            }
            if (! $this->filaTieneContenido($celdas)) {
                continue;
            }

            $valores = [];
            foreach ($mapaColumnas as $colIdx => $clave) {
                $valores[$clave] = $celdas[$colIdx] ?? null;
            }

            if (! $this->filaTieneContenido(array_values($valores))) {
                continue;
            }

            $this->filas[] = [
                'fila' => $i + 1,
                'valores' => $valores,
            ];
        }
    }

    /**
     * Limpia saltos de línea, tildes, puntos y espacios múltiples en nombres de columnas.
     * Ej: "CODIGO\nPATRIMONIAL" -> "codigo_patrimonial", "FECHA \nREG." -> "fecha_reg", "DOC. SUST. " -> "doc_sust".
     */
    public static function normalizarEncabezado(mixed $valor): string
    {
        if ($valor === null) {
            return '';
        }

        $texto = str_replace(["\r\n", "\r", "\n", "\t"], ' ', (string) $valor);
        $ascii = Str::ascii($texto);
        $minuscula = mb_strtolower($ascii);
        $limpio = preg_replace('/[^a-z0-9]+/', '_', $minuscula) ?? '';

        return trim($limpio, '_');
    }

    /**
     * @return list<array{fila: int, valores: array<string, mixed>}>
     */
    public function filas(): array
    {
        return $this->filas;
    }

    public function filaEncabezados(): int
    {
        return $this->filaEncabezados;
    }

    /**
     * @return list<string>
     */
    public function encabezadosDetectados(): array
    {
        return $this->encabezadosDetectados;
    }

    /**
     * @param  list<mixed>  $celdas
     */
    private function filaTieneContenido(array $celdas): bool
    {
        foreach ($celdas as $valor) {
            if ($valor !== null && trim((string) $valor) !== '') {
                return true;
            }
        }

        return false;
    }
}
