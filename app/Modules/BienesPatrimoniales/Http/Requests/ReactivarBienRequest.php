<?php

namespace App\Modules\BienesPatrimoniales\Http\Requests;

use App\Modules\BienesPatrimoniales\Support\CatalogosPatrimoniales;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ReactivarBienRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $estadoNorm = $this->filled('estado')
            ? CatalogosPatrimoniales::normalizarEstado($this->input('estado'))
            : null;

        $this->merge([
            'estado' => $estadoNorm ?? ($this->filled('estado') ? $this->input('estado') : null),
            'ubicacion_id' => $this->input('ubicacion_id') === '' ? null : $this->input('ubicacion_id'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'estado' => ['nullable', 'string', Rule::in(CatalogosPatrimoniales::letrasEstado())],
            'ubicacion_id' => ['nullable', 'integer', 'exists:ubicaciones,id'],
            'motivo' => ['nullable', 'string', 'max:500'],
        ];
    }
}
