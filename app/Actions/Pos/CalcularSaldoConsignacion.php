<?php

namespace App\Actions\Pos;

use App\Enums\EstadoCierre;
use App\Models\CierreCaja;
use App\Models\Consignacion;
use App\Models\Sede;
use Carbon\CarbonInterface;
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
     * Efectivo con el que la sede puede pagar un gasto más en un día abierto: el del propio día más
     * el acumulado sin consignar. No incluye la base de caja; si ya falta base, primero se repone.
     */
    public function disponibleParaGastos(Sede $sede, string $fecha): float
    {
        $cierre = CierreCaja::query()->where('sede_id', $sede->id)->whereDate('fecha', $fecha)->first();
        $netoDelDia = $this->efectivoDelDia($sede, $fecha) - (float) $cierre?->gastos()->sum('valor_gasto');
        $saldo = $this->saldoDe($sede);

        // El saldo ya descuenta el faltante de este día si tiene gastos: sumar solo lo que le sobra.
        return round($saldo + ($cierre?->gastos()->exists() ? max(0.0, $netoDelDia) : $netoDelDia), 2);
    }

    /**
     * Ventas en efectivo de un día menos lo que se pagó a los gestores.
     */
    private function efectivoDelDia(Sede $sede, CarbonInterface|string $fecha): float
    {
        $resumen = $this->resumirCaja->ejecutar($sede, $fecha);

        return (float) $resumen['valor_efectivo_ventas'] - (float) $resumen['valor_pago_gestores'];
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
            ->map(fn (Collection $cierres): float => $cierres->sum(fn (CierreCaja $cierre): float => max(
                0.0,
                round((float) $cierre->getAttribute('gastos_sum_valor_gasto') - $this->efectivoDelDia($cierre->sede, $cierre->fecha), 2),
            )));
    }
}
