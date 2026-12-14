<?php

namespace App\Http\Controllers\Pos;

use App\Enums\CodigoInfraccion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\GuardarPrecioCursoRequest;
use App\Models\Curso;
use App\Models\PrecioCurso;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PrecioCursoController extends Controller
{
    /**
     * Muestra el valor de cada tipo de comparendo, nulo si aún no se ha fijado, y el del curso que resulta.
     */
    public function index(): Response
    {
        $precios = PrecioCurso::query()->get()->keyBy(fn (PrecioCurso $precio) => $precio->codigo_infraccion->value);

        return Inertia::render('Pos/Precios/Index', [
            'porcentajesDescuento' => Curso::PORCENTAJES_DESCUENTO,
            'filas' => collect(CodigoInfraccion::cases())->map(fn (CodigoInfraccion $codigo) => [
                'codigo' => $codigo->value,
                'valor_comparendo' => $precios->get($codigo->value)?->valor_comparendo,
                'valores_curso' => $precios->get($codigo->value)?->valoresCurso(),
            ]),
        ]);
    }

    /**
     * Fija el valor de un tipo de comparendo para los cursos que se registren desde ahora.
     */
    public function store(GuardarPrecioCursoRequest $request): RedirectResponse
    {
        PrecioCurso::updateOrCreate(
            $request->safe()->only('codigo_infraccion'),
            $request->safe()->only('valor_comparendo'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Valor guardado.']);

        return to_route('pos.precios.index');
    }
}
