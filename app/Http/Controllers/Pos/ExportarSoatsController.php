<?php

namespace App\Http\Controllers\Pos;

use App\Actions\Pos\EscribirCsv;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\FiltrarVentasRequest;
use App\Models\Soat;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportarSoatsController extends Controller
{
    /**
     * Descarga en CSV los SOAT de las sedes en un rango de fechas; sin fechas, los de hoy.
     */
    public function __invoke(FiltrarVentasRequest $request, EscribirCsv $escribirCsv): StreamedResponse
    {
        $sedeId = $request->sedeId();

        $soats = Soat::query()
            ->visiblesPara($request->user())
            ->with('sede:id,nombre,ciudad')
            ->whereBetween('fecha', $request->rango())
            ->when($sedeId, fn ($query) => $query->where('sede_id', $sedeId))
            ->orderBy('sede_id')
            ->orderBy('fecha')
            ->orderBy('id')
            ->lazy();

        return $escribirCsv->ejecutar(
            $request->nombreArchivo('soat'),
            [
                'Fecha', 'Sede', 'Ciudad', 'Tipo de documento', 'Número de documento', 'Cliente', 'Celular', 'Correo',
                'Placa', 'Valor del SOAT', 'Forma de pago', 'Valor en efectivo', 'Valor en QR',
            ],
            $soats->map(fn (Soat $soat) => [
                $soat->fecha->toDateString(),
                $soat->sede->nombre,
                $soat->sede->ciudad,
                $soat->tipo_documento->value,
                $soat->numero_documento,
                $soat->nombre_cliente,
                $soat->celular,
                $soat->correo,
                $soat->placa,
                (float) $soat->valor_soat,
                $soat->forma_pago->etiqueta(),
                (float) $soat->valor_efectivo,
                (float) $soat->valor_qr,
            ]),
        );
    }
}
