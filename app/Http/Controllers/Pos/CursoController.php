<?php

namespace App\Http\Controllers\Pos;

use App\Actions\Pos\CalcularPagoGestor;
use App\Actions\Pos\CalcularSaldoConsignacion;
use App\Enums\CodigoInfraccion;
use App\Enums\FormaPago;
use App\Enums\Referido;
use App\Enums\TipoDocumento;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\FiltrarVentasRequest;
use App\Http\Requests\Pos\StoreCursoRequest;
use App\Http\Requests\Pos\UpdateCursoRequest;
use App\Models\CierreCaja;
use App\Models\ComprobanteCurso;
use App\Models\Curso;
use App\Models\ParametroPos;
use App\Models\PrecioCurso;
use App\Models\Sede;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CursoController extends Controller
{
    /**
     * Muestra los cursos de la sede, los más recientes primero; sin fechas, los de hoy. El resumen es
     * siempre el de hoy, aunque se filtre otro rango. El efectivo para gastos es el del día elegido
     * en el formulario del gasto; sin día, el de hoy.
     */
    public function index(FiltrarVentasRequest $request, Sede $sede, CalcularSaldoConsignacion $calcularSaldo): Response
    {
        $desde = $request->validated('desde');
        $hasta = $request->validated('hasta');
        $fechaGasto = $request->validate([
            'fecha_gasto' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ])['fecha_gasto'] ?? today()->toDateString();

        $cursos = $sede->cursos()
            ->when($desde, fn ($query) => $query->where('fecha', '>=', $desde))
            ->when($hasta, fn ($query) => $query->where('fecha', '<=', $hasta))
            ->when(! $desde && ! $hasta, fn ($query) => $query->whereDate('fecha', today()))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();
        $deHoy = $sede->cursos()->whereDate('fecha', today())->get();
        $diaGastoCerrado = CierreCaja::diaCerrado($sede->id, $fechaGasto);

        return Inertia::render('Pos/Cursos/Index', [
            'sede' => $sede,
            'desde' => $desde,
            'hasta' => $hasta,
            'cursos' => $this->sinPagoGestorParaSedes($request, CierreCaja::marcarDiasCerrados($cursos)),
            'resumenHoy' => [
                'cantidad' => $deHoy->count(),
                'valor' => $deHoy->sum(fn (Curso $curso) => (float) $curso->valor_curso),
                'con_descuento' => $deHoy->where('valor_descuento', '>', 0)->count(),
            ],
            'fechaGasto' => $fechaGasto,
            'diaGastoCerrado' => $diaGastoCerrado,
            'valorDisponibleParaGastos' => $diaGastoCerrado ? 0 : max(0.0, $calcularSaldo->disponibleParaGastos($sede, $fechaGasto)),
        ]);
    }

    /**
     * Muestra el formulario para registrar un curso. Solo las sedes activas registran ventas.
     */
    public function create(Sede $sede): Response
    {
        Gate::authorize('operar-sede', $sede);
        abort_unless($sede->es_activa, 403, 'La sede está inactiva.');

        return Inertia::render('Pos/Cursos/Create', [
            'sede' => $sede,
            ...$this->opcionesFormulario(),
            'valorFupa' => ParametroPos::fupaPara($sede),
        ]);
    }

    /**
     * Registra un curso en la sede.
     */
    public function store(StoreCursoRequest $request, Sede $sede, CalcularPagoGestor $calcularPagoGestor): RedirectResponse
    {
        abort_unless($sede->es_activa, 403, 'La sede está inactiva.');

        $datos = $request->datosParaGuardar();
        $comprobantes = $this->guardarComprobantes($request->comprobantes());

        try {
            DB::transaction(function () use ($sede, $datos, $comprobantes, $calcularPagoGestor): void {
                CierreCaja::exigirDiaAbierto($sede->id, $datos['fecha']);

                $curso = $sede->cursos()->make([...$datos, 'valor_pago_gestor' => $calcularPagoGestor->ejecutar(
                    $sede->id,
                    CodigoInfraccion::tryFrom((string) ($datos['codigo_infraccion'] ?? '')),
                    Referido::tryFrom((string) ($datos['referido'] ?? '')),
                )]);
                $curso->esta_completo = $curso->calcularCompleto(count($comprobantes));
                $curso->save();
                $curso->comprobantes()->createMany($comprobantes);
            });
        } catch (Throwable $excepcion) {
            Storage::delete(array_column($comprobantes, 'ruta'));

            throw $excepcion;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Curso registrado.']);

        return to_route('pos.sedes.cursos.index', $sede);
    }

    /**
     * Muestra el formulario de edición del curso; si la caja de su día ya se cerró, solo para verlo.
     */
    public function edit(Request $request, Curso $curso): Response
    {
        Gate::authorize('operar-sede', $curso->sede);

        $precios = PrecioCurso::vigentes();

        if ($curso->codigo_infraccion !== null) {
            $precios[$curso->codigo_infraccion->value][(int) $curso->porcentaje_descuento] = $curso->precio();
        }

        $curso->load('comprobantes');

        return Inertia::render('Pos/Cursos/Edit', [
            'curso' => $this->sinPagoGestorParaSedes($request, collect([$curso]))->first(),
            'sede' => $curso->sede,
            ...$this->opcionesFormulario(),
            'precios' => $precios,
            'valorFupa' => $curso->valor_fupa,
            'soloLectura' => CierreCaja::diaCerrado($curso->sede_id, $curso->fecha),
        ]);
    }

    /**
     * Actualiza los datos del curso. Los comprobantes nuevos reemplazan a los anteriores; si el pago
     * pasa a efectivo, los anteriores se borran.
     */
    public function update(UpdateCursoRequest $request, Curso $curso, CalcularPagoGestor $calcularPagoGestor): RedirectResponse
    {
        $comprobantes = $this->guardarComprobantes($request->comprobantes());
        $rutasAnteriores = [];

        try {
            DB::transaction(function () use ($request, $curso, $comprobantes, $calcularPagoGestor, &$rutasAnteriores): void {
                CierreCaja::exigirDiaAbierto($curso->sede_id, $curso->fecha, $request->validated('fecha'));

                $curso->fill($request->datosParaGuardar());

                if ($curso->isDirty(['codigo_infraccion', 'referido'])) {
                    $curso->valor_pago_gestor = $calcularPagoGestor->ejecutar($curso->sede_id, $curso->codigo_infraccion, $curso->referido);
                }

                if ($comprobantes !== [] || in_array($curso->forma_pago, [null, FormaPago::Efectivo], true)) {
                    $rutasAnteriores = $curso->comprobantes()->pluck('ruta')->all();
                    $curso->comprobantes()->delete();
                    $curso->comprobantes()->createMany($comprobantes);
                }

                $curso->esta_completo = $curso->calcularCompleto($curso->comprobantes()->count());
                $curso->save();
            });
        } catch (Throwable $excepcion) {
            Storage::delete(array_column($comprobantes, 'ruta'));

            throw $excepcion;
        }

        Storage::delete($rutasAnteriores);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Curso actualizado.']);

        return to_route('pos.sedes.cursos.index', $curso->sede_id);
    }

    /**
     * Elimina un curso que el cliente no concretó, con sus comprobantes, mientras el día esté abierto.
     */
    public function destroy(Curso $curso): RedirectResponse
    {
        Gate::authorize('operar-sede', $curso->sede);

        $rutas = DB::transaction(function () use ($curso): array {
            CierreCaja::exigirDiaAbierto($curso->sede_id, $curso->fecha);

            $rutas = $curso->comprobantes()->pluck('ruta')->all();
            $curso->delete();

            return $rutas;
        });

        Storage::delete($rutas);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Curso eliminado.']);

        return back();
    }

    /**
     * Entrega un comprobante de pago a quien opera la sede del curso.
     */
    public function comprobante(ComprobanteCurso $comprobante): StreamedResponse
    {
        Gate::authorize('operar-sede', $comprobante->curso->sede);

        return Storage::download($comprobante->ruta, $comprobante->nombre);
    }

    /**
     * Guarda los comprobantes en el disco privado.
     *
     * @param  list<UploadedFile>  $archivos
     * @return list<array{ruta: string, nombre: string}>
     */
    private function guardarComprobantes(array $archivos): array
    {
        return array_map(fn (UploadedFile $archivo) => [
            'ruta' => $archivo->store('comprobantes-curso') ?: throw new RuntimeException('No se pudo guardar el comprobante.'),
            'nombre' => $archivo->getClientOriginalName(),
        ], $archivos);
    }

    /**
     * Opciones de los selectores del formulario de curso.
     *
     * @return array{tiposDocumento: list<array{valor: string, etiqueta: string}>, codigosInfraccion: list<array{valor: string, etiqueta: string}>, formasPago: list<array{valor: string, etiqueta: string}>, referidos: list<array{valor: string, etiqueta: string}>, porcentajesDescuento: list<int>, precios: array<string, array<int, string>>}
     */
    private function opcionesFormulario(): array
    {
        return [
            'tiposDocumento' => TipoDocumento::opciones(),
            'codigosInfraccion' => CodigoInfraccion::opciones(),
            'formasPago' => FormaPago::opciones(),
            'referidos' => Referido::opciones(),
            'porcentajesDescuento' => Curso::PORCENTAJES_DESCUENTO,
            'precios' => PrecioCurso::vigentes(),
        ];
    }

    /**
     * Oculta el pago al gestor a quien no gestiona POS: el instructor de la sede no lo ve.
     *
     * @param  Collection<int, Curso>  $cursos
     * @return Collection<int, Curso>
     */
    private function sinPagoGestorParaSedes(Request $request, Collection $cursos): Collection
    {
        if (! $request->user()->can('gestionar-pos')) {
            $cursos->each->makeHidden('valor_pago_gestor');
        }

        return $cursos;
    }
}
