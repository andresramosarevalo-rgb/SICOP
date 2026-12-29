<?php

namespace App\Http\Requests\Pos;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CerrarCajaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('operar-sede', $this->route('sede'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'pantallazo_fupa' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'asistencia' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf,xlsx,xls', 'max:5120'],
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
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
            'pantallazo_fupa.required' => 'Adjunte el pantallazo de las FUPAs.',
            'pantallazo_fupa.mimes' => 'El pantallazo debe ser una imagen JPG o PNG, o un PDF.',
            'pantallazo_fupa.max' => 'El pantallazo debe pesar máximo 5 MB.',
            'asistencia.required' => 'Adjunte el archivo de asistencia.',
            'asistencia.mimes' => 'La asistencia debe ser una imagen JPG o PNG, un PDF o un Excel.',
            'asistencia.max' => 'La asistencia debe pesar máximo 5 MB.',
        ];
    }
}
