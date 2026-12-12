<?php

namespace App\Http\Controllers\Pos;

use App\Actions\Pos\CalcularSaldoConsignacion;
use App\Enums\EstadoCierre;
use App\Http\Controllers\Controller;
use App\Models\CierreCaja;
use App\Models\Consignacion;
use App\Models\Sede;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class SaldoConsignacionController extends Controller
{
    /**
     * Días cerrados y consignaciones más recientes que muestra el detalle de una sede.
     */
    private const REGISTROS_VISIBLES = 90;

    /**
     * Muestra el efectivo acumulado de cada sede y lo ya consignado; de la sede elegida, sus
     * consignaciones y sus días cerrados. Quien solo ve una sede entra directo a su detalle.
     */
    public function __invoke(Request $request, CalcularSaldoConsignacion $calcularSaldo): Response
    {
        $sedes = Sede::query()->visiblesPara($request->user())->orderBy('nombre')->get(['id', 'nombre', 'ciudad', 'es_activa']);
        $saldos = $calcularSaldo->ejecutar($sedes);

        $filas = $sedes
            ->map(function (Sede $sede) use ($saldos): array {
                $saldo = $saldos->get($sede->id) ?? throw new LogicException('Falta el saldo de la sede.');

                return ['sede' => $sede, ...$saldo];
            })
            ->filter(fn (array $fila) => $fila['sede']->es_activa || $fila['valor_acumulado'] !== 0.0 || $fila['valor_saldo'] !== 0.0)
            ->values();

        $sede = $filas->count() === 1 ? $filas[0]['sede'] : $sedes->find($request->integer('sede_id'));

        return Inertia::render('Pos/Consignaciones/Index', [
            'filas' => $filas,
            'sedeId' => $sede?->id,
            'consignaciones' => $sede === null ? [] : Consignacion::query()
                ->with('registradoPor:id,name')
                ->where('sede_id', $sede->id)
                ->orderByDesc('fecha_consignacion')
                ->orderByDesc('id')
                ->limit(self::REGISTROS_VISIBLES)
                ->get(),
            'dias' => $sede === null ? [] : CierreCaja::query()
                ->where('sede_id', $sede->id)
                ->where('estado', EstadoCierre::Cerrado)
                ->orderByDesc('fecha')
                ->limit(self::REGISTROS_VISIBLES)
                ->get(['id', 'fecha', 'valor_a_consignar']),
        ]);
    }
}
