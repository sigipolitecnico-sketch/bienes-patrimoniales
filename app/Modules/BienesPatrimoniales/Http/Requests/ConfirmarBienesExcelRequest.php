<?php

namespace App\Modules\BienesPatrimoniales\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ConfirmarBienesExcelRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lote_id' => ['required', 'string'],
            'omitir_errores' => ['nullable', 'boolean'],
        ];
    }
}
