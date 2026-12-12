<?php

namespace App\Modules\BienesPatrimoniales\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PrevisualizarBienesExcelRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $defecto = $this->input('ubicacion_defecto_id');
        if ($defecto === '' || $defecto === null) {
            $this->merge(['ubicacion_defecto_id' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'archivo' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240'],
            'ubicacion_defecto_id' => ['nullable', 'integer', 'exists:ubicaciones,id'],
        ];
    }
}
