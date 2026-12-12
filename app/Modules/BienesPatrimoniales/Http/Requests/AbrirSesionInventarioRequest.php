<?php

namespace App\Modules\BienesPatrimoniales\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class AbrirSesionInventarioRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->input('ubicacion_id') === '') {
            $this->merge(['ubicacion_id' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ubicacion_id' => ['nullable', 'integer', 'exists:ubicaciones,id'],
            'nombre' => ['required', 'string', 'max:150'],
            'observacion' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
