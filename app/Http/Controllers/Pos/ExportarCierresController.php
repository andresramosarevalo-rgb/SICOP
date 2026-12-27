<?php

namespace App\Http\Controllers\Pos;

use App\Actions\Pos\ConsultarCierres;
use App\Actions\Pos\EscribirCsv;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\FiltrarVentasRequest;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportarCierresController extends Controller
{
    /**
     * Descarga en CSV el cierre de caja de las sedes en cada día de un rango; sin fechas, el de hoy.
     * Las sedes que aún no cerraron aparecen como "Sin cerrar".
     */
    public function __invoke(FiltrarVentasRequest $request, ConsultarCierres $consultarCierres, EscribirCsv $escribirCsv): StreamedResponse
    {
        return $escribirCsv->ejecutar(
            $request->nombreArchivo('cierres-de-caja'),
            [
                'Fecha', 'Sede', 'Ciudad', 'Estado', 'Base de caja', 'Ventas en efectivo', 'Pago a gestores', 'Gastos',
                'Efectivo esperado', 'Efectivo contado', 'Diferencia en efectivo', 'Ventas en datáfono',
                'Reportado en datáfono', 'Diferencia en datáfono', 'Ventas en QR', 'Reportado en QR',
                'Diferencia en QR', 'A consignar', 'Faltante del día', 'Justificación', 'Cerrado por', 'Cerrado el',
            ],
            $consultarCierres->ejecutar($request->rango(), $request->sedeId(), $request->user())->map(function (array $fila): array {
                $cierre = $fila['cierre'];
                $numero = fn (?string $valor): ?float => $valor === null ? null : (float) $valor;

                return [
                    $fila['fecha'],
                    $fila['sede']->nombre,
                    $fila['sede']->ciudad,
                    $cierre === null ? 'Sin cerrar' : 'Cerrado',
                    $numero($cierre?->valor_base_caja),
                    $numero($cierre?->valor_efectivo_ventas),
                    $numero($cierre?->valor_pago_gestores),
                    $numero($cierre?->valor_gastos),
                    $numero($cierre?->valor_efectivo_esperado),
                    $numero($cierre?->valor_efectivo_contado),
                    $numero($cierre?->valor_diferencia_efectivo),
                    $numero($cierre?->valor_ventas_datafono),
                    $numero($cierre?->valor_reportado_datafono),
                    $numero($cierre?->valor_diferencia_datafono),
                    $numero($cierre?->valor_ventas_qr),
                    $numero($cierre?->valor_reportado_qr),
                    $numero($cierre?->valor_diferencia_qr),
                    $cierre === null ? null : max(0.0, (float) $cierre->valor_a_consignar),
                    $cierre === null ? null : max(0.0, -(float) $cierre->valor_a_consignar),
                    $cierre?->justificacion,
                    $cierre?->cerradoPor?->name,
                    $cierre?->cerrado_en?->format('Y-m-d H:i'),
                ];
            }),
        );
    }
}
