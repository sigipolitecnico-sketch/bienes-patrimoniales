<?php

namespace App\Modules\Shared\Concerns;

use App\Modules\Shared\Eloquent\BuilderSinBorrado;
use App\Modules\Shared\Exceptions\BorradoFisicoProhibido;
use App\Modules\Shared\Services\AuditoriaService;

/**
 * Capas de proteccion a nivel de modelo (REGLAS.md, seccion 3):
 *  - delete() / forceDelete() / destroy() lanzan excepcion.
 *  - Modelo::query()->delete() lanza excepcion (BuilderSinBorrado).
 *  - Escribe audit_log al crear y al editar.
 * Un modelo puede sobreescribir registraAuditoria() para desactivarlo (tablas ya históricas).
 */
trait RegistroProtegido
{
    protected static function bootRegistroProtegido(): void
    {
        static::deleting(function ($modelo) {
            throw BorradoFisicoProhibido::para($modelo::class);
        });

        static::created(function ($modelo) {
            if ($modelo->registraAuditoria()) {
                AuditoriaService::registrar('crear', $modelo, null, $modelo->getAttributes());
            }
        });

        static::updated(function ($modelo) {
            if ($modelo->registraAuditoria()) {
                $despues = $modelo->getChanges();
                $antes = array_intersect_key($modelo->getRawOriginal(), $despues);
                AuditoriaService::registrar('editar', $modelo, $antes, $despues);
            }
        });
    }

    protected function registraAuditoria(): bool
    {
        return true;
    }

    public function delete()
    {
        throw BorradoFisicoProhibido::para(static::class);
    }

    public function forceDelete()
    {
        throw BorradoFisicoProhibido::para(static::class);
    }

    public function newEloquentBuilder($query)
    {
        return new BuilderSinBorrado($query);
    }
}
