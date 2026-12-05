<?php

namespace Database\Factories;

use App\Enums\Nivel;
use App\Models\Especialidade;
use App\Models\Mecanico;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mecanico>
 */
class MecanicoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'especialidade_id' => fn () => fake()->randomElement(Especialidade::pluck('id')->all()),
            'nivel' => fake()->randomElement(Nivel::cases()),
            'hora_inicio' => '08:00',
            'hora_fim' => '18:00',
        ];
    }
}
