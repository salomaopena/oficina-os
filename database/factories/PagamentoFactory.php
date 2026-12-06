<?php

namespace Database\Factories;

use App\Enums\FormaPagamento;
use App\Models\Pagamento;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pagamento>
 */
class PagamentoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'valor' => fake()->randomFloat(2, 20, 500),
            'forma' => fake()->randomElement(FormaPagamento::cases()),
            'pago_em' => today(),
        ];
    }
}
