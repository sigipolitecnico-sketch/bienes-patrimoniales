<?php

namespace App\Modules\BienesPatrimoniales\Models;

use App\Modules\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class SesionInventario extends BaseModel
{
    protected $table = 'sesiones_inventario';

    protected $fillable = [
        'ubicacion_id',
        'nombre',
        'estado',
        'iniciada_en',
        'cerrada_en',
        'observacion',
    ];

    protected function casts(): array
    {
        return [
            'ubicacion_id' => 'integer',
            'iniciada_en' => 'datetime',
            'cerrada_en' => 'datetime',
        ];
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SesionInventarioItem::class, 'sesion_id');
    }
}
