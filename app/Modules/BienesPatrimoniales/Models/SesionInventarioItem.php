<?php

namespace App\Modules\BienesPatrimoniales\Models;

use App\Modules\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class SesionInventarioItem extends BaseModel
{
    protected $table = 'sesion_inventario_items';

    protected $fillable = [
        'sesion_id',
        'bien_id',
        'codigo_leido',
        'resultado',
        'ubicacion_esperada_id',
        'estado_bien',
        'en_baja',
        'escaneado_en',
    ];

    protected function casts(): array
    {
        return [
            'sesion_id' => 'integer',
            'bien_id' => 'integer',
            'ubicacion_esperada_id' => 'integer',
            'en_baja' => 'boolean',
            'escaneado_en' => 'datetime',
        ];
    }

    public function sesion(): BelongsTo
    {
        return $this->belongsTo(SesionInventario::class, 'sesion_id');
    }

    public function bien(): BelongsTo
    {
        return $this->belongsTo(Bien::class, 'bien_id');
    }

    public function ubicacionEsperada(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_esperada_id');
    }
}
