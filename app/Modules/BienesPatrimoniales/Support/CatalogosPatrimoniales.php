<?php

namespace App\Modules\BienesPatrimoniales\Support;

use Carbon\Carbon;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

final class CatalogosPatrimoniales
{
    /**
     * Campo 9 — Estado del bien (se muestra "Letra - Significado" y se guarda solo la letra).
     *
     * @var array<string, string>
     */
    public const ESTADOS = [
        'N' => 'Nuevo',
        'B' => 'Bueno',
        'R' => 'Regular',
        'M' => 'Malo',
        'X' => 'RAEE',
        'Y' => 'Chatarra',
    ];

    /**
     * Campo 14 — Causal oficial de baja SBN (16 opciones; se guarda solo la letra).
     *
     * @var array<string, string>
     */
    public const CAUSALES_BAJA = [
        'E' => 'Estado de excedencia',
        'O' => 'Obsolescencia técnica',
        'M' => 'Mantenimiento o reparación onerosa',
        'R' => 'Reembolso',
        'C' => 'Reposición',
        'P' => 'Pérdida',
        'H' => 'Hurto',
        'B' => 'Robo',
        'X' => 'Residuos de Aparatos Eléctricos y Electrónicos - RAEE',
        'Y' => 'Estado de chatarra',
        'Z' => 'Siniestro',
        'D' => 'Destrucción accidental',
        'V' => 'Caso de semoviente',
        'F' => 'Saneamiento de bien faltante',
        'S' => 'Otra causal',
        'W' => 'Opinión favorable de baja otorgado por la SBN',
    ];

    /**
     * @return list<string>
     */
    public static function letrasEstado(): array
    {
        return array_keys(self::ESTADOS);
    }

    /**
     * @return list<string>
     */
    public static function letrasCausalBaja(): array
    {
        return array_keys(self::CAUSALES_BAJA);
    }

    /**
     * @return list<array{value: string, label: string, descripcion: string}>
     */
    public static function opcionesEstado(): array
    {
        $lista = [];
        foreach (self::ESTADOS as $codigo => $descripcion) {
            $lista[] = [
                'value' => $codigo,
                'label' => "{$codigo} - {$descripcion}",
                'descripcion' => $descripcion,
            ];
        }

        return $lista;
    }

    /**
     * @return list<array{value: string, label: string, descripcion: string}>
     */
    public static function opcionesCausalBaja(): array
    {
        $lista = [];
        foreach (self::CAUSALES_BAJA as $codigo => $descripcion) {
            $lista[] = [
                'value' => $codigo,
                'label' => "{$codigo} - {$descripcion}",
                'descripcion' => $descripcion,
            ];
        }

        return $lista;
    }

    public static function etiquetaEstado(?string $codigo): string
    {
        if ($codigo === null || trim($codigo) === '') {
            return '—';
        }
        $letra = strtoupper(trim($codigo));
        if (isset(self::ESTADOS[$letra])) {
            return "{$letra} - ".self::ESTADOS[$letra];
        }

        return $codigo;
    }

    public static function nombreEstado(?string $codigo): string
    {
        if ($codigo === null || trim($codigo) === '') {
            return '—';
        }
        $letra = strtoupper(trim($codigo));

        return self::ESTADOS[$letra] ?? $codigo;
    }

    public static function etiquetaCausalBaja(?string $codigo): ?string
    {
        if ($codigo === null || trim($codigo) === '') {
            return null;
        }
        $letra = strtoupper(trim($codigo));
        if (isset(self::CAUSALES_BAJA[$letra])) {
            return "{$letra} - ".self::CAUSALES_BAJA[$letra];
        }

        return $codigo;
    }

    /**
     * Normaliza una entrada de Estado (ej. "B", "B - Bueno", "bueno", "RAEE") a su letra oficial.
     * Devuelve null si no corresponde a ninguna opcion valida.
     */
    public static function normalizarEstado(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        $texto = trim((string) $valor);
        if ($texto === '') {
            return null;
        }

        $mayus = mb_strtoupper($texto, 'UTF-8');
        if (isset(self::ESTADOS[$mayus])) {
            return $mayus;
        }

        if (preg_match('/^([NBRMXY])\s*[-–:]\s*.+$/u', $mayus, $m) === 1) {
            return $m[1];
        }

        $clave = self::normalizarClaveComparacion($texto);

        return match ($clave) {
            'nuevo', 'n' => 'N',
            'bueno', 'buen estado', 'operativo', 'b' => 'B',
            'regular', 'r' => 'R',
            'malo', 'mal estado', 'inoperativo', 'm' => 'M',
            'raee', 'residuos de aparatos electricos y electronicos', 'x' => 'X',
            'chatarra', 'estado de chatarra', 'y' => 'Y',
            default => null,
        };
    }

    /**
     * Normaliza una entrada de Motivo/Causal de baja a su letra oficial SBN (16 opciones).
     * Devuelve null si esta vacia y false si trae un texto que no coincide con ninguna causal.
     */
    public static function normalizarCausalBaja(mixed $valor): string|false|null
    {
        if ($valor === null) {
            return null;
        }

        $texto = trim((string) $valor);
        if ($texto === '') {
            return null;
        }

        $mayus = mb_strtoupper($texto, 'UTF-8');
        if (isset(self::CAUSALES_BAJA[$mayus])) {
            return $mayus;
        }

        if (preg_match('/^([EOMRCPHBXYZDVFSW])\s*[-–:]\s*.+$/u', $mayus, $m) === 1) {
            return $m[1];
        }

        $clave = self::normalizarClaveComparacion($texto);
        foreach (self::CAUSALES_BAJA as $codigo => $descripcion) {
            $descNorm = self::normalizarClaveComparacion($descripcion);
            if ($clave === $descNorm) {
                return $codigo;
            }
        }

        return match ($clave) {
            'excedencia', 'estado de excedencia' => 'E',
            'obsolescencia', 'obsolescencia tecnica' => 'O',
            'mantenimiento', 'reparacion onerosa', 'mantenimiento o reparacion onerosa' => 'M',
            'reembolso' => 'R',
            'reposicion' => 'C',
            'perdida' => 'P',
            'hurto' => 'H',
            'robo' => 'B',
            'raee', 'residuos de aparatos electricos y electronicos raee' => 'X',
            'chatarra', 'estado de chatarra' => 'Y',
            'siniestro' => 'Z',
            'destruccion', 'destruccion accidental' => 'D',
            'semoviente', 'caso de semoviente' => 'V',
            'saneamiento', 'bien faltante', 'saneamiento de bien faltante' => 'F',
            'otra', 'otra causal', 'otros' => 'S',
            'opinion sbn', 'opinion favorable de baja otorgado por la sbn' => 'W',
            default => false,
        };
    }

    /**
     * Normaliza una fecha desde DD/MM/AAAA, YYYY-MM-DD o serial numerico Excel a formato ISO YYYY-MM-DD.
     * Devuelve null si esta vacia y false si trae textos invalidos (ej. "NO", "REVISAR", "32/13/2025").
     */
    public static function parsearFechaPatrimonial(mixed $valor): string|false|null
    {
        if ($valor === null) {
            return null;
        }

        if (is_int($valor) || is_float($valor) || (is_string($valor) && preg_match('/^\d{4,5}(\.\d+)?$/', trim($valor)) === 1)) {
            $numero = (float) $valor;
            if ($numero >= 10000 && $numero <= 80000) {
                try {
                    return Carbon::instance(ExcelDate::excelToDateTimeObject($numero))->format('Y-m-d');
                } catch (Throwable) {
                    return false;
                }
            }

            return false;
        }

        $texto = trim((string) $valor);
        if ($texto === '' || $texto === '—' || $texto === '-') {
            return null;
        }

        // Formato oficial DD/MM/AAAA (o D/M/AAAA, DD-MM-AAAA)
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $texto, $m) === 1) {
            $dia = (int) $m[1];
            $mes = (int) $m[2];
            $anio = (int) $m[3];
            if ($anio >= 1950 && $anio <= 2100 && checkdate($mes, $dia, $anio)) {
                return sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
            }

            return false;
        }

        // Formato ISO YYYY-MM-DD (enviado por <input type="date">)
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $texto, $m) === 1) {
            $anio = (int) $m[1];
            $mes = (int) $m[2];
            $dia = (int) $m[3];
            if ($anio >= 1950 && $anio <= 2100 && checkdate($mes, $dia, $anio)) {
                return sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
            }

            return false;
        }

        return false;
    }

    /**
     * Normaliza nombres de ambientes ignorando tildes, mayusculas/minusculas y espacios dobles.
     */
    public static function normalizarClaveComparacion(string $texto): string
    {
        $sinTildes = Str::ascii(mb_strtolower($texto, 'UTF-8'));
        $limpio = preg_replace('/[^a-z0-9\s]/', ' ', $sinTildes) ?? $sinTildes;
        $compacto = preg_replace('/\s+/', ' ', $limpio) ?? $limpio;

        return trim($compacto);
    }
}
