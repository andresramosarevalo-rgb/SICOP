<?php

namespace App\Actions\Pos;

use App\Models\CierreCaja;
use App\Models\Sede;
use App\Models\User;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class ConsultarCierres
{
    /**
     * Estado del cierre de caja de cada sede en cada día del rango, por fecha y nombre de sede: las
     * sedes activas y las que cerraron ese día, con su cierre si ya lo cerraron o nulo si aún no.
     *
     * @param  array{desde: string, hasta: string}  $rango
     * @return Collection<int, array{fecha: string, sede: Sede, cierre: CierreCaja|null}>
     */
    public function ejecutar(array $rango, ?int $sedeId, User $usuario): Collection
    {
        $cierres = CierreCaja::query()
            ->visiblesPara($usuario)
            ->with('cerradoPor:id,name')
            ->whereBetween('fecha', $rango)
            ->when($sedeId, fn ($query) => $query->where('sede_id', $sedeId))
            ->get()
            ->filter->estaCerrado()
            ->keyBy(fn (CierreCaja $cierre) => $cierre->sede_id.'|'.$cierre->fecha->toDateString());

        $sedes = Sede::query()
            ->visiblesPara($usuario)
            ->when($sedeId, fn ($query) => $query->whereKey($sedeId))
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'ciudad', 'es_activa']);

        return collect(CarbonPeriod::create($rango['desde'], $rango['hasta'])->toArray())
            ->flatMap(fn (CarbonInterface $dia) => $sedes
                ->map(fn (Sede $sede) => [
                    'fecha' => $dia->toDateString(),
                    'sede' => $sede,
                    'cierre' => $cierres->get($sede->id.'|'.$dia->toDateString()),
                ])
                ->filter(fn (array $fila) => $fila['sede']->es_activa || $fila['cierre'] !== null))
            ->values();
    }
}
