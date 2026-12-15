<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\GuardarPrecioCursoRequest;
use App\Models\PrecioCurso;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class PrecioCursoController extends Controller
{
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

        return to_route('pos.valores.index', ['seccion' => 'comparendos']);
    }
}
