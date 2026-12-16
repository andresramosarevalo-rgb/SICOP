<?php

namespace Database\Factories;

use App\Models\ComprobanteCurso;
use App\Models\Curso;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ComprobanteCurso>
 */
class ComprobanteCursoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'curso_id' => Curso::factory(),
            'ruta' => 'comprobantes-curso/'.fake()->uuid().'.pdf',
            'nombre' => 'comprobante.pdf',
        ];
    }
}
