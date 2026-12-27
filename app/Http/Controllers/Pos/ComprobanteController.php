<?php

namespace App\Http\Controllers\Pos;

use App\Actions\Pos\ComprimirArchivos;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\FiltrarVentasRequest;
use App\Models\ComprobanteCurso;
use App\Models\GastoCaja;
use App\Models\Sede;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection as SupportCollection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ComprobanteController extends Controller
{
    /**
     * Muestra los comprobantes de pago por datáfono o QR de los cursos y los soportes de los gastos
     * de caja en un rango de fechas; sin fechas, los de hoy.
     */
    public function index(FiltrarVentasRequest $request): Response
    {
        $sedes = Sede::query()->visiblesPara($request->user())->orderBy('nombre')->get(['id', 'nombre']);

        return Inertia::render('Pos/Comprobantes/Index', [
            ...$request->rango(),
            'sedeId' => $request->sedeId(),
            'sedes' => $sedes,
            'comprobantesCurso' => $this->comprobantesCurso($request),
            'gastos' => $this->gastos($request),
        ]);
    }

    /**
     * Descarga en un .zip los comprobantes y los soportes de gastos del filtro, por sede y fecha.
     */
    public function zip(FiltrarVentasRequest $request, ComprimirArchivos $comprimirArchivos): BinaryFileResponse|RedirectResponse
    {
        $comprobantes = $this->comprobantesCurso($request)->map(fn (ComprobanteCurso $comprobante) => [
            'carpetas' => [$comprobante->curso->sede->nombre, $comprobante->curso->fecha->toDateString()],
            'nombre' => "curso-{$comprobante->curso_id}-{$comprobante->id}-{$comprobante->nombre}",
            'ruta' => $comprobante->ruta,
        ]);
        $soportes = $this->gastos($request)->whereNotNull('ruta_soporte')->map(fn (GastoCaja $gasto) => [
            'carpetas' => [$gasto->cierreCaja->sede->nombre, $gasto->cierreCaja->fecha->toDateString()],
            'nombre' => "gasto-{$gasto->id}-{$gasto->nombre_soporte}",
            'ruta' => (string) $gasto->ruta_soporte,
        ]);

        return $comprimirArchivos->ejecutar(
            'comprobantes-'.implode('-a-', array_unique($request->rango())).'.zip',
            $comprobantes->concat($soportes),
        );
    }

    /**
     * Comprobantes de pago de los cursos del filtro, en las sedes visibles para el usuario.
     *
     * @return Collection<int, ComprobanteCurso>
     */
    private function comprobantesCurso(FiltrarVentasRequest $request): Collection
    {
        return ComprobanteCurso::query()
            ->with('curso:id,sede_id,fecha,forma_pago,valor_curso,numero_documento,tipo_documento', 'curso.sede:id,nombre')
            ->whereHas('curso', fn (Builder $query) => $query->whereIn('sede_id', $this->idsSedes($request))->whereBetween('fecha', $request->rango()))
            ->orderBy('id')
            ->get();
    }

    /**
     * Gastos de caja del filtro, en las sedes visibles para el usuario.
     *
     * @return Collection<int, GastoCaja>
     */
    private function gastos(FiltrarVentasRequest $request): Collection
    {
        return GastoCaja::query()
            ->with('cierreCaja:id,sede_id,fecha', 'cierreCaja.sede:id,nombre')
            ->whereHas('cierreCaja', fn (Builder $query) => $query->whereIn('sede_id', $this->idsSedes($request))->whereBetween('fecha', $request->rango()))
            ->orderBy('id')
            ->get();
    }

    /**
     * Sedes del filtro que el usuario puede ver: la elegida o todas.
     *
     * @return SupportCollection<int, mixed>
     */
    private function idsSedes(FiltrarVentasRequest $request): SupportCollection
    {
        $ids = Sede::query()->visiblesPara($request->user())->pluck('id');

        return $request->sedeId() === null ? $ids : $ids->intersect([$request->sedeId()]);
    }
}
