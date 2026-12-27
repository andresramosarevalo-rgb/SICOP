<?php

namespace App\Http\Controllers\Pos;

use App\Actions\Pos\CalcularSaldoConsignacion;
use App\Actions\Pos\ComprimirArchivos;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\FiltrarVentasRequest;
use App\Http\Requests\Pos\StoreConsignacionRequest;
use App\Models\Consignacion;
use App\Models\Sede;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ConsignacionController extends Controller
{
    /**
     * Registra la consignación de todo o parte del efectivo acumulado de la sede, con su comprobante.
     * El saldo se revisa con la sede bloqueada para que dos consignaciones a la vez no lo superen.
     */
    public function store(StoreConsignacionRequest $request, Sede $sede, CalcularSaldoConsignacion $calcularSaldo): RedirectResponse
    {
        $datos = $request->validated();
        $soporte = $request->file('soporte');

        $rutaSoporte = $soporte->store('soportes-consignacion') ?: throw new RuntimeException('No se pudo guardar el soporte.');

        try {
            DB::transaction(function () use ($request, $sede, $calcularSaldo, $datos, $soporte, $rutaSoporte): void {
                Sede::query()->whereKey($sede->id)->lockForUpdate()->first();

                if (round((float) $datos['valor_consignado'], 2) > $calcularSaldo->saldoDe($sede)) {
                    throw ValidationException::withMessages(['valor_consignado' => 'No puede superar el efectivo acumulado por consignar.']);
                }

                Consignacion::create([
                    'sede_id' => $sede->id,
                    'fecha_consignacion' => $datos['fecha_consignacion'],
                    'valor_consignado' => $datos['valor_consignado'],
                    'referencia' => $datos['referencia'],
                    'ruta_soporte' => $rutaSoporte,
                    'nombre_soporte' => $soporte->getClientOriginalName(),
                    'registrado_por' => $request->user()->id,
                ]);
            });
        } catch (Throwable $excepcion) {
            Storage::delete($rutaSoporte);

            throw $excepcion;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Consignación registrada.']);

        return to_route('pos.consignaciones.index', ['sede_id' => $sede->id]);
    }

    /**
     * Elimina una consignación registrada por error, junto con su comprobante.
     */
    public function destroy(Consignacion $consignacion): RedirectResponse
    {
        Gate::authorize('gestionar-pos');
        abort_unless(request()->user()->puedeVerSede($consignacion->sede_id), 403);

        $consignacion->delete();
        Storage::delete($consignacion->ruta_soporte);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Consignación eliminada.']);

        return to_route('pos.consignaciones.index', ['sede_id' => $consignacion->sede_id]);
    }

    /**
     * Entrega el comprobante de la consignación a quien opera la sede.
     */
    public function soporte(Consignacion $consignacion): StreamedResponse
    {
        Gate::authorize('operar-sede', $consignacion->sede);

        return Storage::download($consignacion->ruta_soporte, $consignacion->nombre_soporte);
    }

    /**
     * Descarga en un .zip los soportes de las consignaciones del filtro, por sede y fecha. Sin
     * fechas, las más recientes, como las muestra la página.
     */
    public function zip(FiltrarVentasRequest $request, ComprimirArchivos $comprimirArchivos): BinaryFileResponse|RedirectResponse
    {
        $rango = $request->filled('desde') || $request->filled('hasta') ? $request->rango() : null;
        $idsSedes = Sede::query()->visiblesPara($request->user())->pluck('id');

        $consignaciones = Consignacion::query()
            ->with('sede:id,nombre')
            ->whereIn('sede_id', $request->sedeId() === null ? $idsSedes : $idsSedes->intersect([$request->sedeId()]))
            ->when($rango, fn ($query) => $query->whereBetween('fecha_consignacion', $rango))
            ->orderByDesc('fecha_consignacion')
            ->orderByDesc('id')
            ->limit(SaldoConsignacionController::REGISTROS_VISIBLES)
            ->get();

        return $comprimirArchivos->ejecutar(
            'consignaciones'.($rango === null ? '' : '-'.implode('-a-', array_unique($rango))).'.zip',
            $consignaciones->map(fn (Consignacion $consignacion) => [
                'carpetas' => [$consignacion->sede->nombre, $consignacion->fecha_consignacion->toDateString()],
                'nombre' => "consignacion-{$consignacion->id}-{$consignacion->nombre_soporte}",
                'ruta' => $consignacion->ruta_soporte,
            ]),
        );
    }
}
