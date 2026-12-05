<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Habilidade;
use App\Models\Mecanico;
use App\Models\OrdemServico;
use App\Models\Perfil;
use App\Models\Servico;
use App\Models\Veiculo;
use Illuminate\Database\Seeder;

class DemonstracaoSeeder extends Seeder
{
    public function run(): void
    {
        $perfilMecanico = Perfil::where('codigo', 'MECANICO')->value('id');
        $perfilCliente = Perfil::where('codigo', 'CLIENTE')->value('id');

        Mecanico::factory(3)->create()->each(
            fn (Mecanico $m) => $m->user->perfis()->attach($perfilMecanico, ['inicio' => today()])
        );

        $habilidades = Habilidade::pluck('id')->all();

        Mecanico::all()->each(
            fn (Mecanico $m) => $m->habilidades()->sync(fake()->randomElements($habilidades, 3))
        );

        Cliente::factory(10)->create()->each(
            fn (Cliente $c) => $c->user->perfis()->attach($perfilCliente, ['inicio' => today()])
        );

        // Cada cliente recebe um ou dois veículos.
        Cliente::all()->each(
            fn (Cliente $c) => Veiculo::factory(fake()->numberBetween(1, 2))->for($c)->create()
        );

        $servicos = Servico::all()->all();

        foreach (range(1, 20) as $i) {
            $ordem = OrdemServico::factory()->create([
                'veiculo_id' => fake()->randomElement(Veiculo::pluck('id')->all()),
            ]);

            foreach (fake()->randomElements($servicos, fake()->numberBetween(1, 3)) as $servico) {
                $ordem->itens()->create([
                    'servico_id' => $servico->id,
                    'quantidade' => fake()->numberBetween(1, 2),
                    'preco_unitario' => $servico->preco,
                ]);
            }

            $ordem->recalcularTotal();
        }
    }
}
