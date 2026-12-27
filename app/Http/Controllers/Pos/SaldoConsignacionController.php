<?php

namespace App\Http\Controllers\Pos;

use App\Actions\Pos\CalcularSaldoConsignacion;
use App\Enums\EstadoCierre;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\FiltrarVentasRequest;
use App\Models\CierreCaja;
use App\Models\Consignacion;
use App\Models\Sede;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class SaldoConsignacionController extends Controller
{
    /**
     * Días cerrados y consignaciones más recientes que muestra el detalle de una sede sin fechas.
     */
    private const REGISTROS_VISIBLES = 90;

    /**
     * Muestra el efectivo acumulado de cada sede y lo ya consignado; de la sede elegida, sus
     * consignaciones y sus días cerrados, del rango si se filtró por fechas. Quien solo ve una sede
     * entra directo a su detalle.
     */
    public function __invoke(FiltrarVentasRequest $request, CalcularSaldoConsignacion $calcularSaldo): Response
    {
        $rango = $request->filled('desde') || $request->filled('hasta') ? $request->rango() : null;

        $sedes = Sede::query()->visiblesPara($request->user())->orderBy('nombre')->get(['id', 'nombre', 'ciudad', 'es_activa']);
        $saldos = $calcularSaldo->ejecutar($sedes);

        $filas = $sedes
            ->map(function (Sede $sede) use ($saldos): array {
                $saldo = $saldos->get($sede->id) ?? throw new LogicException('Falta el saldo de la sede.');

                return ['sede' => $sede, ...$saldo];
            })
            ->filter(fn (array $fila) => $fila['sede']->es_activa || $fila['valor_acumulado'] !== 0.0 || $fila['valor_saldo'] !== 0.0)
            ->values();

        $sede = $filas->count() === 1 ? $filas[0]['sede'] : $sedes->find($request->sedeId());

        return Inertia::render('Pos/Consignaciones/Index', [
            'desde' => $rango['desde'] ?? null,
            'hasta' => $rango['hasta'] ?? null,
            'sedes' => $sedes->map->only(['id', 'nombre'])->values(),
            'filas' => $filas,
            'sedeId' => $sede?->id,
            'consignaciones' => $sede === null ? [] : Consignacion::query()
                ->with('registradoPor:id,name')
                ->where('sede_id', $sede->id)
                ->when($rango, fn ($query) => $query->whereBetween('fecha_consignacion', $rango))
                ->orderByDesc('fecha_consignacion')
                ->orderByDesc('id')
                ->limit(self::REGISTROS_VISIBLES)
                ->get(),
            'dias' => $sede === null ? [] : CierreCaja::query()
                ->where('sede_id', $sede->id)
                ->where('estado', EstadoCierre::Cerrado)
                ->when($rango, fn ($query) => $query->whereBetween('fecha', $rango))
                ->orderByDesc('fecha')
                ->limit(self::REGISTROS_VISIBLES)
                ->get(['id', 'fecha', 'valor_a_consignar']),
        ]);
    }
}
