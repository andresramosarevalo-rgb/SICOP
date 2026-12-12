<?php

namespace App\Actions\Pos;

use App\Enums\EstadoCierre;
use App\Models\CierreCaja;
use App\Models\Curso;
use App\Models\Sede;
use App\Models\Soat;

class ConsultarDiasSinCerrar
{
    /**
     * Días anteriores a hoy en los que la sede vendió o registró gastos y no cerró la caja, del más
     * antiguo al más reciente. El día termina a la medianoche de Colombia.
     *
     * @return list<string>
     */
    public function ejecutar(Sede $sede): array
    {
        $hoy = today(CierreCaja::ZONA_HORARIA)->toDateString();

        $conMovimiento = CierreCaja::query()->whereHas('gastos')->select('fecha')->where('sede_id', $sede->id)->where('fecha', '<', $hoy)->toBase()
            ->union(Curso::query()->select('fecha')->where('sede_id', $sede->id)->where('fecha', '<', $hoy)->toBase())
            ->union(Soat::query()->select('fecha')->where('sede_id', $sede->id)->where('fecha', '<', $hoy)->toBase())
            ->pluck('fecha');

        $cerrados = CierreCaja::query()
            ->where('sede_id', $sede->id)
            ->where('estado', EstadoCierre::Cerrado)
            ->toBase()
            ->pluck('fecha');

        return array_values($conMovimiento->diff($cerrados)->sort()->map(fn (mixed $fecha): string => (string) $fecha)->all());
    }
}
