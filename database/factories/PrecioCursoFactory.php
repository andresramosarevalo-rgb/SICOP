<?php

namespace Database\Factories;

use App\Enums\CodigoInfraccion;
use App\Models\PrecioCurso;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrecioCurso>
 */
class PrecioCursoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo_infraccion' => CodigoInfraccion::C,
            'valor_comparendo' => 633200,
        ];
    }
}
