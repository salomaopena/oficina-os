<?php

namespace Database\Factories;

use App\Enums\StatusOs;
use App\Models\Mecanico;
use App\Models\OrdemServico;
use App\Models\Veiculo;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<OrdemServico>
 */
class OrdemServicoFactory extends Factory
{
    public function definition(): array
    {
        $status = fake()->randomElement(StatusOs::cases());
        $entrada = Carbon::instance(fake()->dateTimeBetween('-60 days', '-5 days'));

        return [
            'veiculo_id' => Veiculo::factory(),
            // O cliente da ordem é o dono atual do veículo.
            'cliente_id' => fn (array $dados) => Veiculo::find($dados['veiculo_id'])->cliente_id,
            'mecanico_id' => fn () => fake()->randomElement(Mecanico::pluck('id')->all()),
            'data_entrada' => $entrada,
            'data_saida' => $status === StatusOs::Concluida
                ? $entrada->copy()->addDays(fake()->numberBetween(0, 4))
                : null,
            'status' => $status,
        ];
    }
}
