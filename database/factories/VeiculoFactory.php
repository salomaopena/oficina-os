<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\Modelo;
use App\Models\Veiculo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Veiculo>
 */
class VeiculoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cliente_id' => Cliente::factory(),
            'modelo_id' => fn () => fake()->randomElement(Modelo::pluck('id')->all()),
            // Placa no padrão Mercosul: ABC1D23
            'placa' => fake()->unique()->regexify('[A-Z]{3}[0-9][A-Z][0-9]{2}'),
            'ano' => fake()->numberBetween(2005, 2026),
            'km_atual' => fake()->numberBetween(1_000, 200_000),
        ];
    }
}
