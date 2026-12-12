<?php

namespace App\Modules\Shared\Providers;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;

final class SharedServiceProvider extends ModuloServiceProvider
{
    protected function rutaBase(): string
    {
        return dirname(__DIR__);
    }

    public function boot(): void
    {
        parent::boot();

        // Ignora celdas vacías al abrir hojas Excel/CSV para evitar inflar RAM con estilos fantasma.
        Config::set('excel.imports.read_only', true);
        Config::set('excel.imports.ignore_empty', true);

        $this->asegurarMemoriaMinima(256);

        // $table->auditoria(): created_at, updated_at (sistema local de un solo usuario: sin autoría por cuenta)
        Blueprint::macro('auditoria', function () {
            $this->timestamps();
        });
    }

    private function asegurarMemoriaMinima(int $minimoMegabytes): void
    {
        $actual = trim((string) ini_get('memory_limit'));
        if ($actual === '' || $actual === '-1') {
            return;
        }

        $unidad = strtolower(substr($actual, -1));
        $numero = (int) $actual;
        $bytesActuales = match ($unidad) {
            'g' => $numero * 1024 * 1024 * 1024,
            'm' => $numero * 1024 * 1024,
            'k' => $numero * 1024,
            default => $numero,
        };

        if ($bytesActuales > 0 && $bytesActuales < ($minimoMegabytes * 1024 * 1024)) {
            @ini_set('memory_limit', "{$minimoMegabytes}M");
        }
    }
}
