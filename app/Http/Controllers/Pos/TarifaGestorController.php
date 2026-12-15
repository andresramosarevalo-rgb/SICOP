<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\GuardarTarifaGestorRequest;
use App\Models\TarifaGestor;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class TarifaGestorController extends Controller
{
    /**
     * Guarda la tarifa base o el ajuste de una sede para un código de infracción.
     */
    public function store(GuardarTarifaGestorRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        TarifaGestor::updateOrCreate(
            ['codigo_infraccion' => $datos['codigo_infraccion'], 'sede_id' => $datos['sede_id'] ?? null],
            ['valor_pago_gestor' => $datos['valor_pago_gestor']],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tarifa guardada.']);

        return to_route('pos.valores.index', ['seccion' => 'gestor', 'sede_id' => $datos['sede_id'] ?? null]);
    }

    /**
     * Quita el ajuste de una sede para que vuelva a aplicarse la tarifa base. La base no se elimina.
     */
    public function destroy(TarifaGestor $tarifa): RedirectResponse
    {
        abort_if($tarifa->sede_id === null, 403, 'La tarifa base no se puede eliminar.');
        abort_unless(request()->user()->puedeVerSede($tarifa->sede_id), 403);

        $tarifa->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ajuste eliminado.']);

        return to_route('pos.valores.index', ['seccion' => 'gestor', 'sede_id' => $tarifa->sede_id]);
    }
}
