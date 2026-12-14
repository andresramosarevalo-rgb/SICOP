<?php

namespace App\Http\Requests\Pos;

use App\Enums\CodigoInfraccion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarPrecioCursoRequest extends FormRequest
{
    /**
     * Los valores son de todas las sedes: solo los cambia el súper administrador.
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
            'codigo_infraccion' => ['required', Rule::enum(CodigoInfraccion::class)],
            'valor_comparendo' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999'],
        ];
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
            'valor_comparendo.gt' => 'El valor debe ser mayor que cero.',
        ];
    }
}
