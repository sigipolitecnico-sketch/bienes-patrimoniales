<?php

namespace App\Modules\BienesPatrimoniales\Support;

use Dompdf\FontMetrics;

/**
 * Calcula cómo entra cada etiqueta (38.5 x 25.5 mm) SIN cortar ni recortar ningún dato.
 *
 * Mide el ancho real del texto con las métricas de Helvetica (las mismas que usa el PDF; en el
 * navegador se usa Arial, que tiene métricas idénticas), parte la descripción y la ubicación en
 * líneas completas y, si el texto es largo, baja el tamaño de letra y achica el código de barras
 * lo necesario. El resultado son líneas ya partidas: el PDF y la vista de impresión solo las pintan.
 */
final class DisenoEtiqueta
{
    /** Área útil dentro del borde y el relleno (mm). */
    public const ANCHO_UTIL_MM = 35.8;

    public const ALTO_UTIL_MM = 23.2;

    private const PT_A_MM = 0.352778;

    private const INTERLINEA = 1.12;

    private const BARRAS_MAX_MM = 10.5;

    private const BARRAS_MIN_MM = 5.0;

    private const CODIGO_PT = 6.8;

    /** Alto fijo del número bajo las barras + separaciones entre bloques (mm). */
    private const FIJO_MM = (self::CODIGO_PT * self::PT_A_MM * 1.05) + 0.4 + 0.6 + 0.6;

    private ?FontMetrics $metricas = null;

    /** @var array<string, string> */
    private array $fuentes = [];

    /**
     * @return array{
     *     descripcion_lineas: list<string>, descripcion_pt: float,
     *     ubicacion_lineas: list<string>, meta_pt: float, barras_mm: float
     * }
     */
    public function calcular(string $descripcion, string $ubicacion, string $estado, string $fecha): array
    {
        $anchoPt = self::ANCHO_UTIL_MM / self::PT_A_MM;

        foreach ([[6.6, 5.2], [6.2, 5.0], [5.8, 4.8], [5.4, 4.6], [5.0, 4.4], [4.6, 4.2], [4.2, 4.0], [3.8, 3.8], [3.4, 3.4]] as [$descPt, $metaPt]) {
            $lineasDesc = $this->partir($descripcion, $anchoPt, 'bold', $descPt);
            $lineasUbic = $this->partir($ubicacion, $anchoPt, 'normal', $metaPt, $this->ancho('Ubicación: ', 'bold', $metaPt));

            // Otras dos líneas fijas: Estado y Fecha Registro (siempre cortas).
            $altoTexto = count($lineasDesc) * $descPt * self::PT_A_MM * self::INTERLINEA
                + (count($lineasUbic) + 2) * $metaPt * self::PT_A_MM * self::INTERLINEA;
            $barras = self::ALTO_UTIL_MM - self::FIJO_MM - $altoTexto;

            if ($barras >= self::BARRAS_MIN_MM + 1.5 || ($barras >= self::BARRAS_MIN_MM && $descPt <= 4.6)) {
                return [
                    'descripcion_lineas' => $lineasDesc,
                    'descripcion_pt' => $descPt,
                    'ubicacion_lineas' => $lineasUbic,
                    'meta_pt' => $metaPt,
                    'barras_mm' => round(min(self::BARRAS_MAX_MM, $barras), 2),
                ];
            }
        }

        // Textos extremos (más de ~250 caracteres): letra mínima, barras mínimas, todo el texto visible.
        return [
            'descripcion_lineas' => $this->partir($descripcion, $anchoPt, 'bold', 3.0),
            'descripcion_pt' => 3.0,
            'ubicacion_lineas' => $this->partir($ubicacion, $anchoPt, 'normal', 3.0, $this->ancho('Ubicación: ', 'bold', 3.0)),
            'meta_pt' => 3.0,
            'barras_mm' => self::BARRAS_MIN_MM,
        ];
    }

    /**
     * Parte un texto en líneas que caben en $anchoPt. Las palabras más largas que una línea se
     * dividen por caracteres (nunca se recortan).
     *
     * @return list<string>
     */
    private function partir(string $texto, float $anchoPt, string $peso, float $pt, float $sangriaPrimera = 0.0): array
    {
        $palabras = preg_split('/\s+/u', trim($texto)) ?: [];
        $lineas = [];
        $actual = '';

        foreach ($palabras as $palabra) {
            if ($palabra === '') {
                continue;
            }
            $candidata = $actual === '' ? $palabra : $actual.' '.$palabra;
            if ($this->ancho($candidata, $peso, $pt) <= $anchoPt - ($lineas === [] ? $sangriaPrimera : 0.0)) {
                $actual = $candidata;

                continue;
            }
            if ($actual !== '') {
                $lineas[] = $actual;
                $actual = '';
            } elseif ($lineas === [] && $sangriaPrimera > 0 && $this->ancho($palabra, $peso, $pt) <= $anchoPt) {
                // No entra junto al rótulo ("Ubicación:") pero sí en una línea completa.
                $lineas[] = '';
                $actual = $palabra;

                continue;
            }
            // Palabra sola más ancha que la línea: se divide por caracteres.
            while ($this->ancho($palabra, $peso, $pt) > ($disponible = $anchoPt - ($lineas === [] ? $sangriaPrimera : 0.0))) {
                $corte = mb_strlen($palabra) - 1;
                while ($corte > 1 && $this->ancho(mb_substr($palabra, 0, $corte), $peso, $pt) > $disponible) {
                    $corte--;
                }
                $lineas[] = mb_substr($palabra, 0, $corte);
                $palabra = mb_substr($palabra, $corte);
            }
            $actual = $palabra;
        }
        if ($actual !== '' || $lineas === []) {
            $lineas[] = $actual;
        }

        return $lineas;
    }

    private function ancho(string $texto, string $peso, float $pt): float
    {
        $metricas = $this->metricas();
        $clave = $peso;
        $this->fuentes[$clave] ??= (string) $metricas->getFont('Helvetica', $peso);

        // +3 % de margen de seguridad por diferencias de redondeo entre PDF y navegador.
        return $metricas->getTextWidth($texto, $this->fuentes[$clave], $pt) * 1.03;
    }

    private function metricas(): FontMetrics
    {
        return $this->metricas ??= app('dompdf.wrapper')->getDomPDF()->getFontMetrics();
    }
}
