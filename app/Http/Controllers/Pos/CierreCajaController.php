<?php

namespace App\Http\Controllers\Pos;

use App\Actions\Pos\CalcularSaldoConsignacion;
use App\Actions\Pos\CerrarCajaDelDia;
use App\Actions\Pos\ReabrirCajaDelDia;
use App\Actions\Pos\ResumirCajaDelDia;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\CerrarCajaRequest;
use App\Http\Requests\Pos\ConsultarCierreRequest;
use App\Http\Requests\Pos\ReabrirCajaRequest;
use App\Models\CierreCaja;
use App\Models\Curso;
use App\Models\Sede;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CierreCajaController extends Controller
{
    /**
     * Muestra el resumen de caja de la sede en un día; sin fecha, el de hoy.
     */
    public function show(ConsultarCierreRequest $request, Sede $sede, ResumirCajaDelDia $resumirCaja, ReabrirCajaDelDia $reabrirCaja, CalcularSaldoConsignacion $calcularSaldo): Response
    {
        $fecha = $request->validated('fecha') ?? today()->toDateString();

        $cierre = CierreCaja::query()->where('sede_id', $sede->id)->whereDate('fecha', $fecha)->first();
        $gastos = $cierre?->gastos()->orderBy('id')->get() ?? collect();
        $resumen = $resumirCaja->ejecutar($sede, $fecha);
        $valorGastos = $gastos->sum(fn ($gasto) => (float) $gasto->valor_gasto);

        if ($cierre?->estaCerrado()) {
            $resumen = [...$resumen, ...$cierre->only(['valor_base_caja', 'valor_efectivo_ventas', 'valor_ventas_datafono', 'valor_ventas_qr', 'valor_pago_gestores'])];
            $valorGastos = (float) $cierre->valor_gastos;
        }

        $cursosDelDia = $sede->cursos()->whereDate('fecha', $fecha)->count();
        $fupasQuedan = $cierre?->estaCerrado() ? (int) $cierre->fupas_restantes : $sede->fupasDisponibles();

        return Inertia::render('Pos/Cierre/Show', [
            'sede' => $sede,
            'fecha' => $fecha,
            'resumen' => $resumen,
            'gastos' => $gastos,
            'valorGastos' => $valorGastos,
            'valorEfectivoEsperado' => (float) $resumen['valor_efectivo_ventas'] - (float) $resumen['valor_pago_gestores'] - $valorGastos,
            'valorAcumuladoPorConsignar' => $calcularSaldo->saldoDe($sede),
            'valorDisponibleParaGastos' => $cierre?->estaCerrado() ? 0 : max(0.0, $calcularSaldo->disponibleParaGastos($sede, $fecha)),
            'estaCerrado' => $cierre?->estaCerrado() ?? false,
            'fupa' => [
                'al_iniciar' => $fupasQuedan + $cursosDelDia,
                'cursos_del_dia' => $cursosDelDia,
                'quedan' => $fupasQuedan,
            ],
            'cierre' => $cierre?->estaCerrado() ? $cierre->load('cerradoPor:id,name') : null,
            'cursosIncompletos' => $cierre?->estaCerrado() ? 0 : Curso::contarIncompletos($sede->id, $fecha),
            'yaSeConsigno' => $cierre?->estaCerrado() ? $reabrirCaja->yaSeConsigno($cierre) : false,
        ]);
    }

    /**
     * Cierra la caja del día con el arqueo de la sede, el pantallazo de las FUPAs y la asistencia,
     * que quedan en el disco privado.
     */
    public function store(CerrarCajaRequest $request, Sede $sede, CerrarCajaDelDia $cerrarCaja): RedirectResponse
    {
        abort_unless($sede->es_activa, 403, 'La sede está inactiva.');

        $fecha = $request->string('fecha')->toString();
        $archivo = $request->file('pantallazo_fupa');
        $pantallazo = [
            'ruta' => $archivo->store('pantallazos-fupa') ?: throw new RuntimeException('No se pudo guardar el pantallazo.'),
            'nombre' => $archivo->getClientOriginalName(),
        ];
        $archivo = $request->file('asistencia');
        $asistencia = [
            'ruta' => $archivo->store('asistencias') ?: throw new RuntimeException('No se pudo guardar la asistencia.'),
            'nombre' => $archivo->getClientOriginalName(),
        ];

        try {
            $cerrarCaja->ejecutar($sede, $fecha, $request->user(), $pantallazo, $asistencia);
        } catch (Throwable $excepcion) {
            Storage::delete([$pantallazo['ruta'], $asistencia['ruta']]);

            throw $excepcion;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Día cerrado.']);

        return to_route('pos.sedes.cierre.show', ['sede' => $sede, 'fecha' => $fecha]);
    }

    /**
     * Entrega el pantallazo de las FUPAs del cierre a quien opera la sede.
     */
    public function pantallazoFupa(CierreCaja $cierre): StreamedResponse
    {
        Gate::authorize('operar-sede', $cierre->sede);
        abort_if($cierre->ruta_pantallazo_fupa === null, 404);

        return Storage::download($cierre->ruta_pantallazo_fupa, $cierre->nombre_pantallazo_fupa);
    }

    /**
     * Entrega el archivo de asistencia del cierre a quien opera la sede.
     */
    public function asistencia(CierreCaja $cierre): StreamedResponse
    {
        Gate::authorize('operar-sede', $cierre->sede);
        abort_if($cierre->ruta_asistencia === null, 404);

        return Storage::download($cierre->ruta_asistencia, $cierre->nombre_asistencia);
    }

    /**
     * Reabre el día cerrado de la sede. Solo lo hace el gerente.
     */
    public function reabrir(ReabrirCajaRequest $request, Sede $sede, ReabrirCajaDelDia $reabrirCaja): RedirectResponse
    {
        $fecha = $request->validated('fecha');
        $cierre = CierreCaja::query()->where('sede_id', $sede->id)->whereDate('fecha', $fecha)->firstOrFail();

        $reabrirCaja->ejecutar($cierre, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Día reabierto.']);

        return to_route('pos.sedes.cierre.show', ['sede' => $sede, 'fecha' => $fecha]);
    }
}
