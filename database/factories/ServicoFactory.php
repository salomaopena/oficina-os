<?php

namespace Database\Factories;

use App\Enums\TipoServico;
use App\Models\Servico;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Servico>
 */
class ServicoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->unique()->words(3, true),
            'tipo' => TipoServico::Servico,
            'preco' => 100,
            'estoque' => null,
            'ativo' => true,
        ];
    }

    /** Uma peça tem estoque. */
    public function peca(int $estoque = 10, float $preco = 50): static
    {
        return $this->state([
            'tipo' => TipoServico::Peca,
            'estoque' => $estoque,
            'preco' => $preco,
        ]);
    }
}
