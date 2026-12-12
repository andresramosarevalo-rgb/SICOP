<?php

namespace App\Actions\Pos;

use App\Enums\EstadoCierre;
use App\Models\CierreCaja;
use App\Models\Consignacion;
use App\Models\Sede;
use Illuminate\Support\Collection;

class CalcularSaldoConsignacion
{
    public function __construct(private ResumirCajaDelDia $resumirCaja) {}

    /**
     * Efectivo acumulado de cada sede sin consignar: lo que dejaron los días cerrados (un día puede
     * restar, si los gestores costaron más que el efectivo) menos lo consignado y menos lo que los
     * días abiertos ya gastaron del acumulado. Un saldo negativo es dinero que salió de la base de caja.
     *
     * @param  Collection<int, Sede>  $sedes
     * @return Collection<int, array{valor_acumulado: float, valor_consignado: float, valor_gastado_sin_cerrar: float, valor_saldo: float}> Indexada por el id de la sede.
     */
    public function ejecutar(Collection $sedes): Collection
    {
        $ids = $sedes->pluck('id');

        $acumulado = CierreCaja::query()
            ->whereIn('sede_id', $ids)
            ->where('estado', EstadoCierre::Cerrado)
            ->groupBy('sede_id')
            ->selectRaw('sede_id, coalesce(sum(valor_a_consignar), 0) as valor')
            ->toBase()
            ->pluck('valor', 'sede_id');

        $consignado = Consignacion::query()
            ->whereIn('sede_id', $ids)
            ->groupBy('sede_id')
            ->selectRaw('sede_id, sum(valor_consignado) as valor')
            ->toBase()
            ->pluck('valor', 'sede_id');

        $gastado = $this->gastadoSinCerrar($ids);

        return $sedes->mapWithKeys(function (Sede $sede) use ($acumulado, $consignado, $gastado): array {
            $cifras = [
                'valor_acumulado' => (float) $acumulado->get($sede->id, 0),
                'valor_consignado' => (float) $consignado->get($sede->id, 0),
                'valor_gastado_sin_cerrar' => (float) $gastado->get($sede->id, 0),
            ];

            return [$sede->id => [
                ...$cifras,
                'valor_saldo' => round($cifras['valor_acumulado'] - $cifras['valor_consignado'] - $cifras['valor_gastado_sin_cerrar'], 2),
            ]];
        });
    }

    /**
     * Saldo sin consignar de una sola sede.
     */
    public function saldoDe(Sede $sede): float
    {
        return $this->ejecutar(collect([$sede]))[$sede->id]['valor_saldo'];
    }

    /**
     * Lo que los gastos de los días abiertos exceden el efectivo de su propio día: ese dinero ya
     * salió del acumulado aunque el día no se haya cerrado.
     *
     * @param  Collection<int, int>  $ids
     * @return Collection<int, float>
     */
    private function gastadoSinCerrar(Collection $ids): Collection
    {
        return CierreCaja::query()
            ->with('sede')
            ->withSum('gastos', 'valor_gasto')
            ->whereIn('sede_id', $ids)
            ->where('estado', EstadoCierre::Abierto)
            ->whereHas('gastos')
            ->get()
            ->groupBy('sede_id')
            ->map(fn (Collection $cierres): float => $cierres->sum(function (CierreCaja $cierre): float {
                $resumen = $this->resumirCaja->ejecutar($cierre->sede, $cierre->fecha);
                $efectivoDelDia = (float) $resumen['valor_efectivo_ventas'] - (float) $resumen['valor_pago_gestores'];

                return max(0.0, round((float) $cierre->getAttribute('gastos_sum_valor_gasto') - $efectivoDelDia, 2));
            }));
    }
}
