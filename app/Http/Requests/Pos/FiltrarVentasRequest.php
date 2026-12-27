<?php

namespace App\Http\Requests\Pos;

use App\Models\Sede;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarVentasRequest extends FormRequest
{
    /**
     * El listado de una sede lo filtra quien la opera; las consignaciones, quien usa POS (cada uno
     * ve solo sus sedes); el resto del consolidado, quien gestiona POS.
     */
    public function authorize(): bool
    {
        $sede = $this->route('sede');

        if ($sede instanceof Sede) {
            return $this->user()->can('operar-sede', $sede);
        }

        return $this->user()->can($this->routeIs('pos.consignaciones.index') ? 'usar-pos' : 'gestionar-pos');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('desde'), 'after_or_equal:desde')],
            'sede_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * Rango del consolidado, siempre con los dos extremos: sin fechas es el día de hoy y con solo
     * la final es ese único día.
     *
     * @return array{desde: string, hasta: string}
     */
    public function rango(): array
    {
        $hasta = $this->validated('hasta') ?? today()->toDateString();

        return [
            'desde' => $this->validated('desde') ?? $hasta,
            'hasta' => $hasta,
        ];
    }

    /**
     * Sede elegida en el consolidado o nulo para todas. No concede acceso: la consulta se limita
     * además a las sedes visibles para el usuario.
     */
    public function sedeId(): ?int
    {
        return $this->filled('sede_id') ? $this->integer('sede_id') : null;
    }

    /**
     * Nombre del CSV con el rango exportado; un solo día lleva una sola fecha.
     */
    public function nombreArchivo(string $prefijo): string
    {
        return $prefijo.'-'.implode('-a-', array_unique($this->rango())).'.csv';
    }

    /**
     * Get the custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_format' => 'Escriba una fecha válida.',
            'hasta.after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
        ];
    }
}
