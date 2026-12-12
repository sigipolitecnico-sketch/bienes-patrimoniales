<?php

namespace App\Modules\BienesPatrimoniales\Services;

use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Models\BienHistorial;

final class HistorialBienService
{
    /**
     * Registra un evento inmutable en bienes_historial.
     *
     * @param  array<string, mixed>|null  $antes
     * @param  array<string, mixed>|null  $despues
     */
    public function registrar(
        Bien $bien,
        string $accion,
        ?array $antes = null,
        ?array $despues = null,
        ?string $motivo = null,
    ): BienHistorial {
        $motivoLimpio = $motivo !== null && trim($motivo) !== '' ? trim($motivo) : null;

        return BienHistorial::create([
            'bien_id' => $bien->id,
            'accion' => $accion,
            'antes' => $antes,
            'despues' => $despues,
            'motivo' => $motivoLimpio,
            'creado_en' => now(),
        ]);
    }

    /**
     * Construye una instantanea serializable de los 14 campos oficiales del bien.
     *
     * @return array<string, mixed>
     */
    public function instantanea(Bien $bien): array
    {
        return [
            'codigo_patrimonial' => $bien->codigo_patrimonial,
            'correlativo' => $bien->correlativo,
            'codigo_margesi' => $bien->codigo_margesi,
            'codigo_unico' => $bien->codigo_unico,
            'descripcion' => $bien->descripcion,
            'marca' => $bien->marca,
            'modelo' => $bien->modelo,
            'color' => $bien->color,
            'serie' => $bien->serie,
            'estado' => $bien->estado,
            'fecha_registro' => $bien->fecha_registro?->format('Y-m-d'),
            'ubicacion_id' => $bien->ubicacion_id,
            'en_baja' => (bool) $bien->en_baja,
            'doc_baja' => $bien->doc_baja,
            'fecha_baja' => $bien->fecha_baja?->format('Y-m-d'),
            'motivo_baja' => $bien->motivo_baja,
        ];
    }
}
