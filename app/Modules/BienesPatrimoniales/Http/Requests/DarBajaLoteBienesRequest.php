<?php

namespace App\Modules\BienesPatrimoniales\Http\Requests;

use App\Modules\BienesPatrimoniales\Support\CatalogosPatrimoniales;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class DarBajaLoteBienesRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $docBaja = is_string($this->input('doc_baja')) ? trim($this->input('doc_baja')) : '';
        $fechaParsed = CatalogosPatrimoniales::parsearFechaPatrimonial($this->input('fecha_baja'));
        $causalNorm = CatalogosPatrimoniales::normalizarCausalBaja($this->input('motivo_baja'));

        $this->merge([
            'doc_baja' => $docBaja === '' ? null : $docBaja,
            'fecha_baja' => $fechaParsed === false ? '__INVALID_DATE__' : $fechaParsed,
            'motivo_baja' => $causalNorm === false ? '__INVALID_CAUSAL__' : $causalNorm,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bien_ids' => ['required', 'array', 'min:1'],
            'bien_ids.*' => ['required', 'integer', 'exists:bienes,id'],
            'doc_baja' => ['required', 'string', 'max:120'],
            'fecha_baja' => ['required', 'date_format:Y-m-d'],
            'motivo_baja' => ['required', 'string', Rule::in(CatalogosPatrimoniales::letrasCausalBaja())],
            'nota' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'doc_baja.required' => 'El número de resolución (DOC baja) es obligatorio.',
            'fecha_baja.required' => 'La fecha de baja es obligatoria (formato DD/MM/AAAA).',
            'fecha_baja.date_format' => 'La fecha de baja no es válida. Use formato DD/MM/AAAA.',
            'motivo_baja.required' => 'Seleccione una causal oficial de baja.',
            'motivo_baja.in' => 'Seleccione una de las 16 causales oficiales SBN.',
        ];
    }
}
