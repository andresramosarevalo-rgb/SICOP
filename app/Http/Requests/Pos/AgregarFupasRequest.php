<?php

namespace App\Http\Requests\Pos;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AgregarFupasRequest extends FormRequest
{
    /**
     * Las FUPAs de las sedes solo las carga el súper administrador.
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
            'cantidad' => ['required', 'integer', 'min:1', 'max:100000'],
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
            'cantidad.integer' => 'Escriba un número entero.',
            'cantidad.min' => 'Agregue al menos una FUPA.',
            'cantidad.max' => 'Agregue máximo :max FUPAs a la vez.',
        ];
    }
}
