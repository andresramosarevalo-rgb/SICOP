<?php

namespace App\Http\Requests\Pos;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreConsignacionRequest extends FormRequest
{
    /**
     * Consigna quien opera la sede, incluido el cajero.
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
            'fecha_consignacion' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'valor_consignado' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999'],
            'referencia' => ['required', 'string', 'max:100'],
            'soporte' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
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
            'fecha_consignacion.before_or_equal' => 'La fecha no puede ser futura.',
            'valor_consignado.gt' => 'El valor debe ser mayor que cero.',
            'soporte.required' => 'Adjunte el comprobante de la consignación.',
            'soporte.mimes' => 'El comprobante debe ser una imagen JPG o PNG, o un PDF.',
            'soporte.max' => 'El comprobante no puede pesar más de 5 MB.',
        ];
    }
}
