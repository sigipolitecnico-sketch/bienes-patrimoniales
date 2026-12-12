<?php

namespace App\Modules\BienesPatrimoniales\Models;

use App\Modules\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabla inmutable de trazabilidad de bienes (ProtegeBorrado::soloAgregar).
 * Cero trabas: motivo es 100 % opcional en toda accion.
 */
final class BienHistorial extends BaseModel
{
    public $timestamps = false;

    protected $table = 'bienes_historial';

    protected $fillable = [
        'bien_id',
        'accion',
        'antes',
        'despues',
        'motivo',
        'creado_en',
    ];

    protected function casts(): array
    {
        return [
            'bien_id' => 'integer',
            'antes' => 'array',
            'despues' => 'array',
            'creado_en' => 'datetime',
        ];
    }

    protected function registraAuditoria(): bool
    {
        return false;
    }

    public function bien(): BelongsTo
    {
        return $this->belongsTo(Bien::class, 'bien_id');
    }
}
