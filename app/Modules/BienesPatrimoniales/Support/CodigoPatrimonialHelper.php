<?php

namespace App\Modules\BienesPatrimoniales\Support;

final class CodigoPatrimonialHelper
{
    /**
     * Limpia el codigo patrimonial SBN conservandolo siempre como texto (8 digitos exactos si es numerico).
     */
    public static function normalizarCodigoPatrimonial(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        if (is_float($valor) && floor($valor) === $valor) {
            $valor = sprintf('%.0f', $valor);
        }

        $limpio = trim((string) $valor);
        if ($limpio === '') {
            return null;
        }

        if (preg_match('/^\d+$/', $limpio) === 1 && strlen($limpio) < 8) {
            return str_pad($limpio, 8, '0', STR_PAD_LEFT);
        }

        return $limpio;
    }

    /**
     * Limpia el correlativo interno y rellena automaticamente con ceros a la izquierda a 4 digitos (ej. 1 -> 0001).
     */
    public static function normalizarCorrelativo(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        if (is_float($valor) && floor($valor) === $valor) {
            $valor = sprintf('%.0f', $valor);
        }

        $limpio = trim((string) $valor);
        if ($limpio === '') {
            return null;
        }

        if (preg_match('/^\d+$/', $limpio) === 1 && strlen($limpio) <= 4) {
            return str_pad($limpio, 4, '0', STR_PAD_LEFT);
        }

        return $limpio;
    }

    /**
     * Limpia el Codigo Margesi (UGEL) conservandolo como texto exacto sin perder ceros a la izquierda.
     */
    public static function normalizarMargesi(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        if (is_float($valor) && floor($valor) === $valor) {
            $valor = sprintf('%.0f', $valor);
        }

        $limpio = trim((string) $valor);

        return $limpio === '' ? null : $limpio;
    }

    /**
     * Compone el codigo de barras de 12 digitos numericos corridos (Codigo patrimonial 8 + Correlativo 4)
     * para que Code 128 Auto active automaticamente Code 128C compacto.
     */
    public static function componerCodigoBarras(?string $codigoPatrimonial, ?string $correlativo): ?string
    {
        $pat = self::normalizarCodigoPatrimonial($codigoPatrimonial);
        $corr = self::normalizarCorrelativo($correlativo);

        if ($pat === null || $corr === null) {
            return null;
        }

        if (preg_match('/^\d{8}$/', $pat) === 1 && preg_match('/^\d{4}$/', $corr) === 1) {
            return "{$pat}{$corr}";
        }

        return "{$pat}{$corr}";
    }

    /**
     * Alias de compatibilidad interna: devuelve los 12 digitos del sticker Code 128.
     */
    public static function componerCodigoUnico(?string $codigoPatrimonial, ?string $correlativo): ?string
    {
        return self::componerCodigoBarras($codigoPatrimonial, $correlativo);
    }

    /**
     * Extrae (codigo_patrimonial, correlativo) desde un codigo escaneado de 12 digitos (740899500001)
     * o con guion heredado (74089950-0001 / 74089950-1).
     *
     * @return array{codigo_patrimonial: string, correlativo: string}|null
     */
    public static function extraerPartesSbn(?string $codigoEscaneado): ?array
    {
        if ($codigoEscaneado === null) {
            return null;
        }

        $limpio = self::normalizarGuionesHid(trim($codigoEscaneado));

        if (preg_match('/^(\d{8})(\d{4})$/', $limpio, $m) === 1) {
            return [
                'codigo_patrimonial' => $m[1],
                'correlativo' => $m[2],
            ];
        }

        if (preg_match('/^(\d{8})-(\d{1,4})$/', $limpio, $m) === 1) {
            return [
                'codigo_patrimonial' => $m[1],
                'correlativo' => str_pad($m[2], 4, '0', STR_PAD_LEFT),
            ];
        }

        return null;
    }

    /**
     * Normaliza separadores de pistolas HID en distribucion US sobre teclado ES.
     */
    public static function normalizarGuionesHid(string $codigo): string
    {
        return preg_replace("/([A-Za-z0-9])['´`?](?=[A-Za-z0-9])/u", '$1-', $codigo) ?? $codigo;
    }

    /**
     * Genera candidatos equivalentes para busqueda por escaner:
     *  - 12 digitos corridos (746481190043) <-> con guion (74648119-0043)
     *  - variantes HID ES/US
     *
     * @return list<string>
     */
    public static function candidatosBusqueda(string $codigo): array
    {
        $limpio = trim($codigo);
        if ($limpio === '') {
            return [];
        }

        $base = array_values(array_unique([
            $limpio,
            self::normalizarGuionesHid($limpio),
            str_replace(["'", '´', '`', '?'], '-', $limpio),
        ]));

        $candidatos = [];
        foreach ($base as $item) {
            $candidatos[] = $item;

            if (preg_match('/^(\d{8})(\d{4})$/', $item, $m) === 1) {
                $candidatos[] = "{$m[1]}-{$m[2]}";
            }

            if (preg_match('/^(\d{8})-(\d{1,4})$/', $item, $m) === 1) {
                $corr4 = str_pad($m[2], 4, '0', STR_PAD_LEFT);
                $candidatos[] = "{$m[1]}{$corr4}";
                $candidatos[] = "{$m[1]}-{$corr4}";
            }
        }

        return array_values(array_unique($candidatos));
    }

    /**
     * Variantes para busquedas parciales LIKE en el catalogo.
     *
     * @return list<string>
     */
    public static function variantesTerminoParcial(string $termino): array
    {
        $limpio = trim($termino);
        if ($limpio === '') {
            return [];
        }

        $variantes = [$limpio];
        $normHid = self::normalizarGuionesHid($limpio);
        if ($normHid !== $limpio) {
            $variantes[] = $normHid;
        }

        if (preg_match('/^(\d{8})(\d{1,4})$/', $limpio, $m) === 1) {
            $variantes[] = "{$m[1]}-{$m[2]}";
            if (strlen($m[2]) < 4) {
                $variantes[] = $m[1].str_pad($m[2], 4, '0', STR_PAD_LEFT);
            }
        }

        if (preg_match('/^(\d{8})-(\d{1,4})$/', $limpio, $m) === 1) {
            $variantes[] = "{$m[1]}{$m[2]}";
            $corr4 = str_pad($m[2], 4, '0', STR_PAD_LEFT);
            $variantes[] = "{$m[1]}{$corr4}";
        }

        return array_values(array_unique($variantes));
    }
}
