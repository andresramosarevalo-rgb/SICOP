<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\AgregarFupasRequest;
use App\Http\Requests\Pos\GuardarValoresSedeRequest;
use App\Models\ParametroPos;
use App\Models\Sede;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ValorSedeController extends Controller
{
    /**
     * Guarda el valor de la FUPA y, por sede, la base de caja y si cobra la FUPA. Aplica a los
     * cursos y cierres desde ahora; los ya registrados no cambian.
     */
    public function store(GuardarValoresSedeRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            ParametroPos::vigentes()->fill(['valor_fupa' => $request->validated('valor_fupa')])->save();

            foreach ($request->validated('sedes') as $datos) {
                Sede::query()->whereKey($datos['id'])->firstOrFail()->update([
                    'valor_base_caja' => $datos['valor_base_caja'],
                    'cobra_fupa' => $datos['cobra_fupa'] ?? false,
                ]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Valores guardados.']);

        return to_route('pos.valores.index', ['seccion' => 'sedes']);
    }

    /**
     * Suma FUPAs al inventario de la sede. La primera carga marca desde cuándo los cursos las gastan.
     */
    public function agregarFupas(AgregarFupasRequest $request, Sede $sede): RedirectResponse
    {
        DB::transaction(function () use ($request, $sede): void {
            $sede = Sede::query()->whereKey($sede->id)->lockForUpdate()->firstOrFail();

            $sede->update([
                'fupas_cargadas' => $sede->fupas_cargadas + $request->integer('cantidad'),
                'fupas_desde' => $sede->fupas_desde ?? now(),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'FUPAs agregadas.']);

        return to_route('pos.valores.index', ['seccion' => 'sedes']);
    }
}
