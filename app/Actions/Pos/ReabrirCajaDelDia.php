<?php

namespace App\Actions\Pos;

use App\Enums\EstadoCierre;
use App\Models\CierreCaja;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReabrirCajaDelDia
{
    public function __construct(private CalcularSaldoConsignacion $calcularSaldo) {}

    /**
     * Reabre un día cerrado para corregirlo. Se descartan las cifras del arqueo, porque se vuelven
     * a calcular al cerrar de nuevo, y queda constancia de quién lo reabrió. Los gastos se conservan;
     * el pantallazo de las FUPAs y la asistencia se borran porque se piden otra vez al cerrar.
     */
    public function ejecutar(CierreCaja $cierre, User $usuario): CierreCaja
    {
        $rutasArchivos = [];

        $cierre = DB::transaction(function () use ($cierre, $usuario, &$rutasArchivos): CierreCaja {
            Sede::query()->whereKey($cierre->sede_id)->lockForUpdate()->first();
            $cierre->refresh();

            abort_unless($cierre->estaCerrado(), 403, 'El día no está cerrado.');
            abort_if($this->yaSeConsigno($cierre), 403, 'El efectivo de este día ya se consignó: elimine la consignación antes de reabrirlo.');

            $rutasArchivos = array_filter([$cierre->ruta_pantallazo_fupa, $cierre->ruta_asistencia]);

            $cierre->update([
                'estado' => EstadoCierre::Abierto,
                'valor_base_caja' => null,
                'valor_efectivo_ventas' => null,
                'valor_pago_gestores' => null,
                'valor_gastos' => null,
                'valor_efectivo_esperado' => null,
                'valor_efectivo_contado' => null,
                'valor_diferencia_efectivo' => null,
                'valor_ventas_datafono' => null,
                'valor_reportado_datafono' => null,
                'valor_diferencia_datafono' => null,
                'valor_ventas_qr' => null,
                'valor_reportado_qr' => null,
                'valor_diferencia_qr' => null,
                'valor_a_consignar' => null,
                'fupas_restantes' => null,
                'ruta_pantallazo_fupa' => null,
                'nombre_pantallazo_fupa' => null,
                'ruta_asistencia' => null,
                'nombre_asistencia' => null,
                'justificacion' => null,
                'cerrado_por' => null,
                'cerrado_en' => null,
                'reabierto_por' => $usuario->id,
                'reabierto_en' => now(),
            ]);

            return $cierre;
        });

        if ($rutasArchivos !== []) {
            Storage::delete($rutasArchivos);
        }

        return $cierre;
    }

    /**
     * Indica si el efectivo del día ya salió del acumulado de la sede: al reabrirlo, lo consignado
     * superaría lo que respaldan los demás días cerrados.
     */
    public function yaSeConsigno(CierreCaja $cierre): bool
    {
        $saldo = $this->calcularSaldo->ejecutar(collect([$cierre->sede]))[$cierre->sede_id];

        return $saldo['valor_consignado'] > 0 && $saldo['valor_saldo'] < max(0.0, (float) $cierre->valor_a_consignar);
    }
}
