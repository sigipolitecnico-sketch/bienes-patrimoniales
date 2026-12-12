<?php

namespace App\Modules\BienesPatrimoniales\Providers;

use App\Modules\Shared\Providers\ModuloServiceProvider;

/** Sistema local de un solo usuario: sin login, sin roles ni Policies. */
final class BienesPatrimonialesServiceProvider extends ModuloServiceProvider
{
    protected function rutaBase(): string
    {
        return dirname(__DIR__);
    }
}
