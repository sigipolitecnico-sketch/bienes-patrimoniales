<?php

use App\Modules\BienesPatrimoniales\Providers\BienesPatrimonialesServiceProvider;
use App\Modules\Shared\Providers\SharedServiceProvider;
use App\Providers\AppServiceProvider;

// Shared SIEMPRE primero (registra macros de Blueprint usadas por las migraciones).
return [
    AppServiceProvider::class,
    SharedServiceProvider::class,
    BienesPatrimonialesServiceProvider::class,
];
