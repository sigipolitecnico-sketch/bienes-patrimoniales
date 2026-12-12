<?php

namespace App\Modules\BienesPatrimoniales\Http\Requests;

use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Support\CatalogosPatrimoniales;
use App\Modules\BienesPatrimoniales\Support\CodigoPatrimonialHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class GuardarBienRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $patrimonial = CodigoPatrimonialHelper::normalizarCodigoPatrimonial($this->input('codigo_patrimonial'));
        $correlativo = CodigoPatrimonialHelper::normalizarCorrelativo($this->input('correlativo'));
        $margesi = CodigoPatrimonialHelper::normalizarMargesi($this->input('codigo_margesi'));

        $estadoNorm = CatalogosPatrimoniales::normalizarEstado($this->input('estado'));
        $estadoMerge = $estadoNorm ?? (is_string($this->input('estado')) ? trim($this->input('estado')) : '');

        $fechaRegInput = $this->has('fecha_registro')
            ? $this->input('fecha_registro')
            : $this->input('fecha_entrada');
        $fechaRegParsed = CatalogosPatrimoniales::parsearFechaPatrimonial($fechaRegInput);

        $docBaja = is_string($this->input('doc_baja')) ? trim($this->input('doc_baja')) : '';
        $docBaja = $docBaja === '' ? null : $docBaja;

        $fechaBajaRaw = $this->input('fecha_baja');
        $fechaBajaParsed = CatalogosPatrimoniales::parsearFechaPatrimonial($fechaBajaRaw);

        $motivoBajaRaw = $this->input('motivo_baja');
        $motivoBajaNorm = CatalogosPatrimoniales::normalizarCausalBaja($motivoBajaRaw);

        $ubicacion = $this->input('ubicacion_id');

        $this->merge([
            'codigo_patrimonial' => $patrimonial,
            'correlativo' => $correlativo,
            'codigo_margesi' => $margesi,
            'estado' => $estadoMerge,
            'fecha_registro' => $fechaRegParsed === false ? '__INVALID_DATE__' : $fechaRegParsed,
            'ubicacion_id' => ($ubicacion === '' || $ubicacion === null) ? null : (int) $ubicacion,
            'doc_baja' => $docBaja,
            'fecha_baja' => $fechaBajaParsed === false ? '__INVALID_DATE__' : $fechaBajaParsed,
            'motivo_baja' => $motivoBajaNorm === false ? '__INVALID_CAUSAL__' : $motivoBajaNorm,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'codigo_patrimonial' => ['required', 'string', 'regex:/^[0-9]{8}$/'],
            'correlativo' => ['required', 'string', 'regex:/^[0-9]{4}$/'],
            'codigo_margesi' => ['nullable', 'string', 'max:60'],
            'descripcion' => ['required', 'string', 'max:1000'],
            'marca' => ['nullable', 'string', 'max:100'],
            'modelo' => ['nullable', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:60'],
            'serie' => ['nullable', 'string', 'max:100'],
            'estado' => ['required', 'string', Rule::in(CatalogosPatrimoniales::letrasEstado())],
            'fecha_registro' => ['nullable', 'date_format:Y-m-d'],
            'ubicacion_id' => ['required', 'integer', 'exists:ubicaciones,id'],
            'doc_baja' => ['nullable', 'string', 'max:120'],
            'fecha_baja' => ['nullable', 'date_format:Y-m-d'],
            'motivo_baja' => ['nullable', 'string', Rule::in(CatalogosPatrimoniales::letrasCausalBaja())],
            'motivo' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codigo_patrimonial.required' => 'El código patrimonial es obligatorio (8 dígitos).',
            'codigo_patrimonial.regex' => 'El código patrimonial debe ser un texto numérico exacto de 8 dígitos.',
            'correlativo.required' => 'El correlativo es obligatorio (4 dígitos, ej. 0001).',
            'correlativo.regex' => 'El correlativo debe tener formato numérico de hasta 4 dígitos (ej. 0001).',
            'descripcion.required' => 'La descripción del bien es obligatoria.',
            'estado.required' => 'Seleccione el estado del bien.',
            'estado.in' => 'Seleccione un estado válido (N, B, R, M, X, Y).',
            'fecha_registro.date_format' => 'La fecha de registro no es válida. Use el formato DD/MM/AAAA.',
            'ubicacion_id.required' => 'La ubicación es obligatoria (seleccione un ambiente del catálogo).',
            'ubicacion_id.exists' => 'El ambiente seleccionado no existe en el catálogo institucional.',
            'fecha_baja.date_format' => 'La fecha de baja no es válida. Use formato DD/MM/AAAA (no se admiten textos como NO o REVISAR).',
            'motivo_baja.in' => 'Seleccione una de las 16 causales oficiales SBN para el motivo de baja.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Bien|null $bien */
                $bien = $this->route('bien');
                $pat = $this->input('codigo_patrimonial');
                $corr = $this->input('correlativo');
                $margesi = $this->input('codigo_margesi');

                if (is_string($pat) && preg_match('/^\d{8}$/', $pat) === 1 && is_string($corr) && preg_match('/^\d{4}$/', $corr) === 1) {
                    $duplicadoPar = Bien::query()
                        ->when($bien !== null, fn ($q) => $q->where('id', '<>', $bien->id))
                        ->where('codigo_patrimonial', $pat)
                        ->where('correlativo', $corr)
                        ->exists();

                    if ($duplicadoPar) {
                        $validator->errors()->add(
                            'correlativo',
                            "Ya existe un bien registrado con el código patrimonial {$pat} y correlativo {$corr}.",
                        );
                    }
                }

                if (is_string($margesi) && $margesi !== '') {
                    $duplicadoMargesi = Bien::query()
                        ->when($bien !== null, fn ($q) => $q->where('id', '<>', $bien->id))
                        ->whereRaw('LOWER(codigo_margesi) = ?', [mb_strtolower($margesi)])
                        ->exists();

                    if ($duplicadoMargesi) {
                        $validator->errors()->add(
                            'codigo_margesi',
                            "El Código Margesí '{$margesi}' ya pertenece a otro bien registrado.",
                        );
                    }
                }

                // Validacion de bloque atomico de baja: o los 3 llenos, o los 3 vacios
                $doc = $this->input('doc_baja');
                $fecha = $this->input('fecha_baja');
                $motivo = $this->input('motivo_baja');

                $llenos = ($doc !== null ? 1 : 0) + ($fecha !== null ? 1 : 0) + ($motivo !== null ? 1 : 0);
                if ($llenos > 0 && $llenos < 3) {
                    $mensajeBloque = 'Control de bajas: DOC baja, Fecha de baja y Motivo de baja son obligatorios en bloque (llene los tres juntos o deje los tres vacíos).';
                    if ($doc === null) {
                        $validator->errors()->add('doc_baja', $mensajeBloque);
                    }
                    if ($fecha === null) {
                        $validator->errors()->add('fecha_baja', $mensajeBloque);
                    }
                    if ($motivo === null) {
                        $validator->errors()->add('motivo_baja', $mensajeBloque);
                    }
                }
            },
        ];
    }
}
