<?php

namespace App\Modules\BienesPatrimoniales\Models;

use App\Modules\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Bien extends BaseModel
{
    protected $table = 'bienes';

    protected $fillable = [
        'codigo_patrimonial',
        'correlativo',
        'codigo_margesi',
        'codigo_unico',
        'descripcion',
        'marca',
        'modelo',
        'color',
        'serie',
        'estado',
        'fecha_registro',
        'ubicacion_id',
        'en_baja',
        'doc_baja',
        'fecha_baja',
        'motivo_baja',
    ];

    protected function casts(): array
    {
        return [
            'ubicacion_id' => 'integer',
            'fecha_registro' => 'date',
            'en_baja' => 'boolean',
            'fecha_baja' => 'date',
        ];
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_id');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(BienHistorial::class, 'bien_id');
    }

    public function itemsInventario(): HasMany
    {
        return $this->hasMany(SesionInventarioItem::class, 'bien_id');
    }
}
