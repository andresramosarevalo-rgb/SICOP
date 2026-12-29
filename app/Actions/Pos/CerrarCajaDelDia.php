<?php

namespace App\Actions\Pos;

use App\Enums\EstadoCierre;
use App\Models\CierreCaja;
use App\Models\Curso;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CerrarCajaDelDia
{
    public function __construct(private ResumirCajaDelDia $resumirCaja) {}

    /**
     * Cierra el día de una sede: calcula el arqueo con las ventas y los gastos del día, congela
     * las cifras y deja constancia de quién cerró. El cierre no pide conteos: el efectivo contado, el datáfono
     * y el QR quedan iguales a lo que registra el sistema, así que no hay diferencias que justificar. No cierra si algún curso del día tiene información pendiente.
     * Guarda las FUPAs que quedan para el día siguiente con el pantallazo que las respalda, y la asistencia del día.
     *
     * @param  array{ruta: string, nombre: string}  $pantallazoFupa
     * @param  array{ruta: string, nombre: string}  $asistencia
     */
    public function ejecutar(Sede $sede, string $fecha, User $usuario, array $pantallazoFupa, array $asistencia): CierreCaja
    {
        return DB::transaction(function () use ($sede, $fecha, $usuario, $pantallazoFupa, $asistencia): CierreCaja {
            Sede::query()->whereKey($sede->id)->lockForUpdate()->first();

            $cierre = CierreCaja::query()->where('sede_id', $sede->id)->whereDate('fecha', $fecha)->lockForUpdate()->first()
                ?? CierreCaja::create(['sede_id' => $sede->id, 'fecha' => $fecha]);

            abort_if($cierre->estaCerrado(), 403, 'El día ya está cerrado.');

            $incompletos = Curso::contarIncompletos($sede->id, $fecha);

            if ($incompletos > 0) {
                throw ValidationException::withMessages(['fecha' => trans_choice(
                    '{1} Falta completar la información de un curso. Complételo antes de cerrar el día.|[2,*] Falta completar la información de :count cursos. Complételos antes de cerrar el día.',
                    $incompletos,
                )]);
            }

            $resumen = $this->resumirCaja->ejecutar($sede, $fecha);
            $gastos = $this->centavos($cierre->gastos()->sum('valor_gasto'));

            $base = $this->centavos($resumen['valor_base_caja']);
            $esperado = $base + $this->centavos($resumen['valor_efectivo_ventas']) - $this->centavos($resumen['valor_pago_gestores']) - $gastos;
            $contado = $esperado;
            $reportadoDatafono = $this->centavos($resumen['valor_ventas_datafono']);
            $reportadoQr = $this->centavos($resumen['valor_ventas_qr']);

            $cierre->update([
                'estado' => EstadoCierre::Cerrado,
                'valor_base_caja' => $this->pesos($base),
                'valor_efectivo_ventas' => $resumen['valor_efectivo_ventas'],
                'valor_pago_gestores' => $resumen['valor_pago_gestores'],
                'valor_gastos' => $this->pesos($gastos),
                'valor_efectivo_esperado' => $this->pesos($esperado),
                'valor_efectivo_contado' => $this->pesos($contado),
                'valor_diferencia_efectivo' => '0.00',
                'valor_ventas_datafono' => $resumen['valor_ventas_datafono'],
                'valor_reportado_datafono' => $this->pesos($reportadoDatafono),
                'valor_diferencia_datafono' => '0.00',
                'valor_ventas_qr' => $resumen['valor_ventas_qr'],
                'valor_reportado_qr' => $this->pesos($reportadoQr),
                'valor_diferencia_qr' => '0.00',
                'valor_a_consignar' => $this->pesos($contado - $base),
                'fupas_restantes' => $sede->fupasDisponibles(),
                'ruta_pantallazo_fupa' => $pantallazoFupa['ruta'],
                'nombre_pantallazo_fupa' => $pantallazoFupa['nombre'],
                'ruta_asistencia' => $asistencia['ruta'],
                'nombre_asistencia' => $asistencia['nombre'],
                'cerrado_por' => $usuario->id,
                'cerrado_en' => now(),
            ]);

            return $cierre;
        });
    }

    /**
     * Pasa un valor en pesos a centavos enteros para sumar y comparar sin errores de redondeo.
     */
    private function centavos(float|int|string $valor): int
    {
        return (int) round((float) $valor * 100);
    }

    /**
     * Pasa centavos a pesos con dos decimales.
     */
    private function pesos(int $centavos): string
    {
        return number_format($centavos / 100, 2, '.', '');
    }
}
