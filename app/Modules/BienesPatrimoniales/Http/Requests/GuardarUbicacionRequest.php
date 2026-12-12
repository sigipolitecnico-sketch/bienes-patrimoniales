<?php

namespace App\Modules\BienesPatrimoniales\Http\Requests;

use App\Modules\BienesPatrimoniales\Models\Ubicacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GuardarUbicacionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Ubicacion|null $ubicacion */
        $ubicacion = $this->route('ubicacion');

        return [
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('ubicaciones', 'nombre')->ignore($ubicacion?->id),
            ],
            'alias' => ['nullable'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
