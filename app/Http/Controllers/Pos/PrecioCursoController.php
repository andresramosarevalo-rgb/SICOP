<?php

namespace App\Http\Controllers\Pos;

use App\Enums\CodigoInfraccion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\GuardarPrecioCursoRequest;
use App\Models\PrecioCurso;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PrecioCursoController extends Controller
{
    /**
     * Muestra el precio del curso de cada tipo de comparendo; nulo si aún no se ha fijado.
     */
    public function index(): Response
    {
        $precios = PrecioCurso::vigentes();

        return Inertia::render('Pos/Precios/Index', [
            'filas' => collect(CodigoInfraccion::cases())->map(fn (CodigoInfraccion $codigo) => [
                'codigo' => $codigo->value,
                'valor_curso' => $precios[$codigo->value] ?? null,
            ]),
        ]);
    }

    /**
     * Fija el precio de un tipo de comparendo para los cursos que se registren desde ahora.
     */
    public function store(GuardarPrecioCursoRequest $request): RedirectResponse
    {
        PrecioCurso::updateOrCreate(
            $request->safe()->only('codigo_infraccion'),
            $request->safe()->only('valor_curso'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Precio guardado.']);

        return to_route('pos.precios.index');
    }
}
