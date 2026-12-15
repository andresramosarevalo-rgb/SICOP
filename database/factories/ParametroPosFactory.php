<?php

namespace Database\Factories;

use App\Models\ParametroPos;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ParametroPos>
 */
class ParametroPosFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'valor_fupa' => 20000,
        ];
    }
}
