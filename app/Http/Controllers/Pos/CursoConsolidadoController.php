<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\FiltrarVentasRequest;
use App\Models\CierreCaja;
use App\Models\Curso;
use App\Models\Sede;
use Inertia\Inertia;
use Inertia\Response;

class CursoConsolidadoController extends Controller
{
    /**
     * Muestra los cursos de las sedes en un rango de fechas; sin fechas, los de hoy.
     */
    public function __invoke(FiltrarVentasRequest $request): Response
    {
        $rango = $request->rango();
        $sedeId = $request->sedeId();

        $cursos = Curso::query()
            ->visiblesPara($request->user())
            ->with('sede:id,nombre,ciudad')
            ->whereBetween('fecha', $rango)
            ->when($sedeId, fn ($query) => $query->where('sede_id', $sedeId))
            ->orderBy('sede_id')
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        return Inertia::render('Pos/Cursos/Consolidado', [
            ...$rango,
            'sedeId' => $sedeId,
            'sedes' => Sede::query()->visiblesPara($request->user())->orderBy('nombre')->get(['id', 'nombre']),
            'cursos' => CierreCaja::marcarDiasCerrados($cursos),
            'valorTotal' => $cursos->sum(fn (Curso $curso) => (float) $curso->valor_curso),
        ]);
    }
}
