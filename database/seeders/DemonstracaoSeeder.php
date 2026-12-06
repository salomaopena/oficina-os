<?php

namespace Database\Seeders;

use App\Enums\StatusOs;
use App\Models\Cliente;
use App\Models\Habilidade;
use App\Models\Mecanico;
use App\Models\OrdemServico;
use App\Models\Perfil;
use App\Models\Servico;
use App\Models\User;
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

        // As contas de teste precisam ter o que ver.
        $joao = User::firstWhere('email', 'mecanico@oficina.test')->mecanico;
        $maria = User::firstWhere('email', 'cliente@oficina.test')->cliente;
        $veiculoDaMaria = $maria->veiculos()->value('id');

        foreach (range(1, 20) as $i) {
            $dados = ['veiculo_id' => fake()->randomElement(Veiculo::pluck('id')->all())];

            if ($i <= 4) {
                $dados['mecanico_id'] = $joao->id;
            } elseif ($i <= 6) {
                $dados['veiculo_id'] = $veiculoDaMaria;
            }

            $ordem = OrdemServico::factory()->create($dados);

            $this->chamarApoio($ordem, $joao, forcarJoao: in_array($i, [7, 8]));

            foreach (fake()->randomElements($servicos, fake()->numberBetween(1, 3)) as $servico) {
                $ordem->itens()->create([
                    'servico_id' => $servico->id,
                    'quantidade' => fake()->numberBetween(1, 2),
                    'preco_unitario' => $servico->preco,
                ]);
            }

            $ordem->recalcularTotal();

            // Um histórico coerente com o status sorteado.
            $atendente = User::firstWhere('email', 'atendente@oficina.test');
            $ordem->registrarHistorico(null, StatusOs::Pendente, $atendente, 'Ordem aberta');

            if ($ordem->status !== StatusOs::Pendente) {
                $ordem->registrarHistorico(StatusOs::Pendente, $ordem->status, $ordem->mecanico->user);
            }
        }
    }

    /** Um carro com vários problemas chama outros especialistas. */
    private function chamarApoio(OrdemServico $ordem, Mecanico $joao, bool $forcarJoao): void
    {
        $outros = Mecanico::whereKeyNot($ordem->mecanico_id)->pluck('id');

        $escolhidos = $forcarJoao && $ordem->mecanico_id !== $joao->id
            ? collect([$joao->id])
            : (fake()->boolean(35) ? $outros->random(fake()->numberBetween(1, 2))->all() : []);

        $ordem->apoio()->sync($escolhidos);
    }
}
