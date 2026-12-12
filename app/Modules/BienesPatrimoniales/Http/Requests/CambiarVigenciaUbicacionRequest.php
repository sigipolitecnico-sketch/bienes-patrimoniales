<?php

namespace App\Modules\BienesPatrimoniales\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CambiarVigenciaUbicacionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'activo' => ['required', 'boolean'],
        ];
    }
}
