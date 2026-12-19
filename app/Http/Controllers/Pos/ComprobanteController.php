<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\FiltrarVentasRequest;
use App\Models\ComprobanteCurso;
use App\Models\GastoCaja;
use App\Models\Sede;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class ComprobanteController extends Controller
{
    /**
     * Muestra los comprobantes de pago por datáfono o QR de los cursos y los soportes de los gastos
     * de caja en un rango de fechas; sin fechas, los de hoy.
     */
    public function __invoke(FiltrarVentasRequest $request): Response
    {
        $rango = $request->rango();
        $sedeId = $request->sedeId();
        $sedes = Sede::query()->visiblesPara($request->user())->orderBy('nombre')->get(['id', 'nombre']);
        $idsSedes = $sedeId === null ? $sedes->pluck('id') : $sedes->pluck('id')->intersect([$sedeId]);

        return Inertia::render('Pos/Comprobantes/Index', [
            ...$rango,
            'sedeId' => $sedeId,
            'sedes' => $sedes,
            'comprobantesCurso' => ComprobanteCurso::query()
                ->with('curso:id,sede_id,fecha,forma_pago,valor_curso,numero_documento,tipo_documento', 'curso.sede:id,nombre')
                ->whereHas('curso', fn (Builder $query) => $query->whereIn('sede_id', $idsSedes)->whereBetween('fecha', $rango))
                ->orderBy('id')
                ->get(),
            'gastos' => GastoCaja::query()
                ->with('cierreCaja:id,sede_id,fecha', 'cierreCaja.sede:id,nombre')
                ->whereHas('cierreCaja', fn (Builder $query) => $query->whereIn('sede_id', $idsSedes)->whereBetween('fecha', $rango))
                ->orderBy('id')
                ->get(),
        ]);
    }
}
