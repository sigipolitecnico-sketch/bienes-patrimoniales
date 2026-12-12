<?php

namespace App\Modules\BienesPatrimoniales\Http\Requests;

use App\Modules\BienesPatrimoniales\Support\CatalogosPatrimoniales;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class EdicionRapidaBienRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $estadoNorm = CatalogosPatrimoniales::normalizarEstado($this->input('estado'));
        $ubicacion = $this->input('ubicacion_id');

        $merge = [
            'estado' => $estadoNorm ?? $this->input('estado'),
        ];

        if ($ubicacion !== null && $ubicacion !== '') {
            $merge['ubicacion_id'] = (int) $ubicacion;
        }

        if ($this->hasAny(['doc_baja', 'fecha_baja', 'motivo_baja'])) {
            $docBaja = is_string($this->input('doc_baja')) ? trim($this->input('doc_baja')) : '';
            $fechaParsed = CatalogosPatrimoniales::parsearFechaPatrimonial($this->input('fecha_baja'));
            $causalNorm = CatalogosPatrimoniales::normalizarCausalBaja($this->input('motivo_baja'));

            $merge['doc_baja'] = $docBaja === '' ? null : $docBaja;
            $merge['fecha_baja'] = $fechaParsed === false ? '__INVALID_DATE__' : $fechaParsed;
            $merge['motivo_baja'] = $causalNorm === false ? '__INVALID_CAUSAL__' : $causalNorm;
        }

        $this->merge($merge);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'estado' => ['required', 'string', Rule::in(CatalogosPatrimoniales::letrasEstado())],
            'ubicacion_id' => ['required', 'integer', 'exists:ubicaciones,id'],
            'descripcion' => ['sometimes', 'required', 'string', 'max:1000'],
            'marca' => ['sometimes', 'nullable', 'string', 'max:100'],
            'modelo' => ['sometimes', 'nullable', 'string', 'max:100'],
            'color' => ['sometimes', 'nullable', 'string', 'max:60'],
            'serie' => ['sometimes', 'nullable', 'string', 'max:100'],
            'doc_baja' => ['sometimes', 'nullable', 'string', 'max:120'],
            'fecha_baja' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'motivo_baja' => ['sometimes', 'nullable', 'string', Rule::in(CatalogosPatrimoniales::letrasCausalBaja())],
            'motivo' => ['nullable', 'string', 'max:500'],
        ];
    }
}
