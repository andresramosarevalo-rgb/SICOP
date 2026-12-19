<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\FiltrarVentasRequest;
use App\Models\CierreCaja;
use App\Models\Sede;
use App\Models\Soat;
use Inertia\Inertia;
use Inertia\Response;

class SoatConsolidadoController extends Controller
{
    /**
     * Muestra los SOAT de las sedes en un rango de fechas; sin fechas, los de hoy.
     */
    public function __invoke(FiltrarVentasRequest $request): Response
    {
        $rango = $request->rango();
        $sedeId = $request->sedeId();

        $soats = Soat::query()
            ->visiblesPara($request->user())
            ->with('sede:id,nombre,ciudad')
            ->whereBetween('fecha', $rango)
            ->when($sedeId, fn ($query) => $query->where('sede_id', $sedeId))
            ->orderBy('sede_id')
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        return Inertia::render('Pos/Soats/Consolidado', [
            ...$rango,
            'sedeId' => $sedeId,
            'sedes' => Sede::query()->visiblesPara($request->user())->orderBy('nombre')->get(['id', 'nombre']),
            'soats' => CierreCaja::marcarDiasCerrados($soats),
            'valorTotal' => $soats->sum(fn (Soat $soat) => (float) $soat->valor_soat),
        ]);
    }
}
