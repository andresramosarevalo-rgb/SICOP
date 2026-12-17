<?php

namespace App\Http\Controllers\Pos;

use App\Enums\CodigoInfraccion;
use App\Http\Controllers\Controller;
use App\Models\Curso;
use App\Models\ParametroPos;
use App\Models\PrecioCurso;
use App\Models\Sede;
use App\Models\TarifaGestor;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ValorController extends Controller
{
    /**
     * Muestra los valores del punto de venta por pestañas. El súper administrador ve los
     * comparendos, el gestor y las sedes; el administrador de una sede, solo el gestor.
     */
    public function index(Request $request): Response
    {
        $usuario = $request->user();
        $secciones = $usuario->esSuperAdmin() ? ['comparendos', 'gestor', 'sedes'] : ['gestor'];
        $seccion = in_array($request->query('seccion'), $secciones, true) ? $request->query('seccion') : $secciones[0];

        return Inertia::render('Pos/Valores/Index', [
            'secciones' => $secciones,
            'seccion' => $seccion,
            ...match ($seccion) {
                'comparendos' => ['comparendos' => $this->comparendos()],
                'gestor' => ['gestor' => $this->gestor($usuario, $request->integer('sede_id'))],
                'sedes' => ['sedes' => $this->sedes()],
            },
        ]);
    }

    /**
     * Valor de cada tipo de comparendo, nulo si aún no se ha fijado, y el del curso que resulta.
     *
     * @return array{porcentajesDescuento: list<int>, filas: list<array{codigo: string, valor_comparendo: string|null, valores_curso: array<int, string>|null}>}
     */
    private function comparendos(): array
    {
        $precios = PrecioCurso::query()->get()->keyBy(fn (PrecioCurso $precio) => $precio->codigo_infraccion->value);

        return [
            'porcentajesDescuento' => Curso::PORCENTAJES_DESCUENTO,
            'filas' => array_map(fn (CodigoInfraccion $codigo) => [
                'codigo' => $codigo->value,
                'valor_comparendo' => $precios->get($codigo->value)?->valor_comparendo,
                'valores_curso' => $precios->get($codigo->value)?->valoresCurso(),
            ], CodigoInfraccion::cases()),
        ];
    }

    /**
     * Tarifa base del gestor por tipo de comparendo o, si se elige una sede, el ajuste de esa sede.
     * Quien no es súper administrador solo ve su sede.
     *
     * @return array<string, mixed>
     */
    private function gestor(User $usuario, int $sedeId): array
    {
        $sede = Sede::query()->visiblesPara($usuario)->find($sedeId)
            ?? ($usuario->esSuperAdmin() ? null : Sede::query()->visiblesPara($usuario)->first());
        $tarifas = TarifaGestor::query()
            ->whereNull('sede_id')
            ->when($sede, fn ($query) => $query->orWhere('sede_id', $sede->id))
            ->get();

        return [
            'sedes' => Sede::query()->visiblesPara($usuario)->orderBy('nombre')->get(['id', 'nombre']),
            'puedeEditarBase' => $usuario->esSuperAdmin(),
            'sedeId' => $sede?->id,
            'filas' => array_map(fn (CodigoInfraccion $codigo) => [
                'codigo' => $codigo->value,
                'valor_base' => $tarifas->first(fn (TarifaGestor $tarifa) => $tarifa->sede_id === null && $tarifa->codigo_infraccion === $codigo)->valor_pago_gestor ?? '0.00',
                'ajuste' => $tarifas->first(fn (TarifaGestor $tarifa) => $tarifa->sede_id !== null && $tarifa->codigo_infraccion === $codigo)?->only(['id', 'valor_pago_gestor']),
            ], CodigoInfraccion::cases()),
        ];
    }

    /**
     * Valor de la FUPA y, por sede, su base de caja, si cobra la FUPA y cuántas FUPAs le quedan.
     *
     * @return array<string, mixed>
     */
    private function sedes(): array
    {
        return [
            'valorFupa' => ParametroPos::vigentes()->valor_fupa,
            'filas' => Sede::query()->orderBy('nombre')->get()->map(fn (Sede $sede) => [
                ...$sede->only(['id', 'nombre', 'ciudad', 'valor_base_caja', 'cobra_fupa']),
                'fupas_disponibles' => $sede->fupasDisponibles(),
            ]),
        ];
    }
}
