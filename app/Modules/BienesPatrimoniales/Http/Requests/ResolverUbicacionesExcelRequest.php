<?php

namespace App\Modules\BienesPatrimoniales\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ResolverUbicacionesExcelRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lote_id' => ['required', 'string'],
            'decisiones' => ['required', 'array', 'min:1'],
            'decisiones.*.clave' => ['required', 'string'],
            'decisiones.*.modo' => ['required', 'string', Rule::in(['vincular', 'crear'])],
            'decisiones.*.ubicacion_id' => ['nullable', 'integer', 'exists:ubicaciones,id'],
            'decisiones.*.guardar_alias' => ['nullable', 'boolean'],
            'decisiones.*.nombre_nuevo' => ['nullable', 'string', 'max:100'],
        ];
    }
}
