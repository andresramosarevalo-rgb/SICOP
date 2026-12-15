<?php

namespace App\Http\Requests\Pos;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GuardarValoresSedeRequest extends FormRequest
{
    /**
     * Los valores de las sedes solo los cambia el súper administrador.
     */
    public function authorize(): bool
    {
        return $this->user()->can('gestionar-sedes');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'valor_fupa' => ['nullable', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999'],
            'sedes' => ['required', 'array'],
            'sedes.*.id' => ['required', 'integer', 'distinct', Rule::exists('sedes', 'id')],
            'sedes.*.valor_base_caja' => ['required', 'numeric', 'min:0', 'decimal:0,2', 'max:9999999999999'],
            'sedes.*.cobra_fupa' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $sedes = $this->input('sedes');
            $alguienCobra = is_array($sedes) && array_any($sedes, fn ($sede) => is_array($sede) && filter_var($sede['cobra_fupa'] ?? false, FILTER_VALIDATE_BOOLEAN));

            if ($alguienCobra && blank($this->input('valor_fupa'))) {
                $validator->errors()->add('valor_fupa', 'Escriba el valor de la FUPA: hay sedes que la cobran.');
            }
        }];
    }

    /**
     * Get the custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'valor_fupa.gt' => 'La FUPA debe ser mayor que cero.',
            'sedes.*.valor_base_caja.min' => 'El valor no puede ser negativo.',
            'sedes.*.id.exists' => 'Seleccione una sede registrada.',
        ];
    }
}
