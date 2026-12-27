<?php

namespace App\Http\Controllers\Pos;

use App\Actions\Pos\ConsultarCierres;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\FiltrarVentasRequest;
use App\Models\Sede;
use Inertia\Inertia;
use Inertia\Response;

class CierreCajaGeneralController extends Controller
{
    /**
     * Muestra el estado del cierre de caja de las sedes en cada día de un rango; sin fechas, el de hoy.
     */
    public function __invoke(FiltrarVentasRequest $request, ConsultarCierres $consultarCierres): Response
    {
        $rango = $request->rango();
        $filas = $consultarCierres->ejecutar($rango, $request->sedeId(), $request->user());

        return Inertia::render('Pos/Cierre/Index', [
            ...$rango,
            'sedeId' => $request->sedeId(),
            'sedes' => Sede::query()->visiblesPara($request->user())->orderBy('nombre')->get(['id', 'nombre']),
            'filas' => $filas,
            'valorTotalAConsignar' => $filas->sum(fn (array $fila) => max(0.0, (float) ($fila['cierre']->valor_a_consignar ?? 0))),
        ]);
    }
}
