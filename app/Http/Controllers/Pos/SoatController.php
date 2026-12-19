<?php

namespace App\Http\Controllers\Pos;

use App\Enums\FormaPago;
use App\Enums\TipoDocumento;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\FiltrarVentasRequest;
use App\Http\Requests\Pos\StoreSoatRequest;
use App\Http\Requests\Pos\UpdateSoatRequest;
use App\Models\CierreCaja;
use App\Models\Sede;
use App\Models\Soat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SoatController extends Controller
{
    /**
     * Muestra los SOAT de la sede, los más recientes primero; sin fechas, todos. El resumen es
     * siempre el de hoy, aunque se filtre otro rango.
     */
    public function index(FiltrarVentasRequest $request, Sede $sede): Response
    {
        $desde = $request->validated('desde');
        $hasta = $request->validated('hasta');

        $soats = $sede->soats()
            ->when($desde, fn ($query) => $query->where('fecha', '>=', $desde))
            ->when($hasta, fn ($query) => $query->where('fecha', '<=', $hasta))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();
        $deHoy = $sede->soats()->whereDate('fecha', today())->get();

        return Inertia::render('Pos/Soats/Index', [
            'sede' => $sede,
            'desde' => $desde,
            'hasta' => $hasta,
            'soats' => CierreCaja::marcarDiasCerrados($soats),
            'resumenHoy' => [
                'cantidad' => $deHoy->count(),
                'valor' => $deHoy->sum(fn (Soat $soat) => (float) $soat->valor_soat),
                'con_datafono' => $deHoy->where('forma_pago', FormaPago::Datafono)->count(),
            ],
        ]);
    }

    /**
     * Muestra el formulario para registrar un SOAT. Solo las sedes activas registran ventas.
     */
    public function create(Sede $sede): Response
    {
        Gate::authorize('operar-sede', $sede);
        abort_unless($sede->es_activa, 403, 'La sede está inactiva.');

        return Inertia::render('Pos/Soats/Create', [
            'sede' => $sede,
            'tiposDocumento' => TipoDocumento::opciones(),
            'formasPago' => FormaPago::opciones(FormaPago::PARA_SOAT),
        ]);
    }

    /**
     * Registra un SOAT en la sede.
     */
    public function store(StoreSoatRequest $request, Sede $sede): RedirectResponse
    {
        abort_unless($sede->es_activa, 403, 'La sede está inactiva.');

        DB::transaction(function () use ($request, $sede): void {
            CierreCaja::exigirDiaAbierto($sede->id, $request->validated('fecha'));

            $sede->soats()->create($request->datosParaGuardar());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'SOAT registrado.']);

        return to_route('pos.sedes.soats.index', $sede);
    }

    /**
     * Muestra el formulario de edición del SOAT; si la caja de su día ya se cerró, solo para verlo.
     */
    public function edit(Soat $soat): Response
    {
        Gate::authorize('operar-sede', $soat->sede);

        return Inertia::render('Pos/Soats/Edit', [
            'soat' => $soat,
            'sede' => $soat->sede,
            'tiposDocumento' => TipoDocumento::opciones(),
            'formasPago' => FormaPago::opciones(FormaPago::PARA_SOAT),
            'soloLectura' => CierreCaja::diaCerrado($soat->sede_id, $soat->fecha),
        ]);
    }

    /**
     * Actualiza los datos del SOAT.
     */
    public function update(UpdateSoatRequest $request, Soat $soat): RedirectResponse
    {
        DB::transaction(function () use ($request, $soat): void {
            CierreCaja::exigirDiaAbierto($soat->sede_id, $soat->fecha, $request->validated('fecha'));

            $soat->update($request->datosParaGuardar());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'SOAT actualizado.']);

        return to_route('pos.sedes.soats.index', $soat->sede_id);
    }
}
