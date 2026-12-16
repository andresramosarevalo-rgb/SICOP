<?php

namespace App\Http\Requests\Pos;

use App\Models\Curso;

class UpdateCursoRequest extends StoreCursoRequest
{
    /**
     * Solo quien opera la sede del registro puede modificarlo.
     */
    public function authorize(): bool
    {
        $curso = $this->route('curso');

        return $curso instanceof Curso && $this->user()->can('operar-sede', $curso->sede);
    }

    /**
     * El curso conserva el precio con que se registró, aunque haya cambiado, salvo que se corrija
     * el tipo de comparendo o su descuento.
     */
    protected function buscarPrecio(): ?string
    {
        $curso = $this->route('curso');

        return $curso instanceof Curso && $curso->codigo_infraccion?->value === $this->input('codigo_infraccion')
            && (int) $curso->porcentaje_descuento === (int) $this->input('porcentaje_descuento')
            ? $curso->precio()
            : parent::buscarPrecio();
    }

    /**
     * El curso conserva la FUPA con que se registró.
     */
    protected function buscarFupa(): string
    {
        $curso = $this->route('curso');

        return $curso instanceof Curso ? $curso->valor_fupa : '0.00';
    }
}
