<?php

namespace App\Modules\BienesPatrimoniales\Models;

use App\Modules\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Ubicacion extends BaseModel
{
    protected $table = 'ubicaciones';

    protected $fillable = [
        'nombre',
        'alias',
        'unificada_en_id',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'alias' => 'array',
            'unificada_en_id' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function unificadaEn(): BelongsTo
    {
        return $this->belongsTo(self::class, 'unificada_en_id');
    }

    public function ubicacionesUnificadas(): HasMany
    {
        return $this->hasMany(self::class, 'unificada_en_id');
    }

    public function bienes(): HasMany
    {
        return $this->hasMany(Bien::class, 'ubicacion_id');
    }

    public function sesionesInventario(): HasMany
    {
        return $this->hasMany(SesionInventario::class, 'ubicacion_id');
    }
}
