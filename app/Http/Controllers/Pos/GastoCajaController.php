<?php

namespace App\Http\Controllers\Pos;

use App\Actions\Pos\CalcularSaldoConsignacion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\StoreGastoCajaRequest;
use App\Models\CierreCaja;
use App\Models\GastoCaja;
use App\Models\Sede;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class GastoCajaController extends Controller
{
    /**
     * Registra un gasto del día con su soporte, si lo trae. El soporte queda en el disco privado. Solo se paga
     * con efectivo que la sede tenga: el del día más el acumulado sin consignar.
     */
    public function store(StoreGastoCajaRequest $request, Sede $sede, CalcularSaldoConsignacion $calcularSaldo): RedirectResponse
    {
        abort_unless($sede->es_activa, 403, 'La sede está inactiva.');

        $datos = $request->validated();
        $soporte = $request->file('soporte');

        $rutaSoporte = $soporte instanceof UploadedFile
            ? ($soporte->store('soportes-caja') ?: throw new RuntimeException('No se pudo guardar el soporte.'))
            : null;

        try {
            DB::transaction(function () use ($sede, $calcularSaldo, $datos, $soporte, $rutaSoporte): void {
                CierreCaja::exigirDiaAbierto($sede->id, $datos['fecha']);

                $disponible = $calcularSaldo->disponibleParaGastos($sede, $datos['fecha']);

                if (round((float) $datos['valor_gasto'], 2) > $disponible) {
                    throw ValidationException::withMessages(['valor_gasto' => 'No hay efectivo suficiente para este gasto. Disponible: $ '.number_format(max(0.0, $disponible), 0, ',', '.').'.']);
                }

                $cierre = CierreCaja::query()->where('sede_id', $sede->id)->whereDate('fecha', $datos['fecha'])->first()
                    ?? CierreCaja::create(['sede_id' => $sede->id, 'fecha' => $datos['fecha']]);

                $cierre->gastos()->create([
                    'concepto' => $datos['concepto'],
                    'valor_gasto' => $datos['valor_gasto'],
                    'ruta_soporte' => $rutaSoporte,
                    'nombre_soporte' => $soporte instanceof UploadedFile ? $soporte->getClientOriginalName() : null,
                ]);
            });
        } catch (Throwable $excepcion) {
            if ($rutaSoporte !== null) {
                Storage::delete($rutaSoporte);
            }

            throw $excepcion;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Gasto registrado.']);

        return back();
    }

    /**
     * Elimina un gasto de un día que aún no está cerrado, junto con su soporte.
     */
    public function destroy(GastoCaja $gasto): RedirectResponse
    {
        $cierre = $gasto->cierreCaja;

        Gate::authorize('operar-sede', $cierre->sede);

        DB::transaction(function () use ($cierre, $gasto): void {
            CierreCaja::exigirDiaAbierto($cierre->sede_id, $cierre->fecha);

            $gasto->delete();
        });

        if ($gasto->ruta_soporte !== null) {
            Storage::delete($gasto->ruta_soporte);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Gasto eliminado.']);

        return to_route('pos.sedes.cierre.show', ['sede' => $cierre->sede_id, 'fecha' => $cierre->fecha->toDateString()]);
    }

    /**
     * Entrega el soporte de un gasto a quien opera la sede.
     */
    public function soporte(GastoCaja $gasto): StreamedResponse
    {
        Gate::authorize('operar-sede', $gasto->cierreCaja->sede);
        abort_if($gasto->ruta_soporte === null, 404);

        return Storage::download($gasto->ruta_soporte, $gasto->nombre_soporte);
    }
}
