<?php

namespace Database\Seeders;

use App\Enums\FormaPagamento;
use App\Enums\StatusOs;
use App\Enums\TipoServico;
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

        $atendente = User::firstWhere('email', 'atendente@oficina.test');

        foreach (range(1, 20) as $i) {
            $dados = ['veiculo_id' => fake()->randomElement(Veiculo::pluck('id')->all())];

            if ($i <= 4) {
                $dados['mecanico_id'] = $joao->id;
            } elseif ($i <= 6) {
                $dados['veiculo_id'] = $veiculoDaMaria;
            }

            $ordem = $this->criarOrdem($dados, $servicos, $atendente);

            // Duas ordens para o João aparecerem na fila dele como apoio.
            if (in_array($i, [7, 8]) && $ordem->mecanico_id !== $joao->id) {
                $ordem->apoio()->syncWithoutDetaching([$joao->id]);
            }
        }

        $this->criarPassado($joao, $maria, $servicos, $atendente);
    }

    /** Ordens já concluídas nos meses anteriores, para os gráficos terem o que contar. */
    private function criarPassado(Mecanico $joao, Cliente $maria, array $servicos, User $atendente): void
    {
        // Sem o João e sem a Maria: as telas das contas de teste continuam iguais.
        $veiculos = Veiculo::whereNotIn('cliente_id', array_filter([$maria->id, $joao->user->cliente?->id]))
            ->pluck('id')
            ->all();
        $mecanicos = Mecanico::whereKeyNot($joao->id)->pluck('id')->all();

        // De cinco meses atrás até o mês atual (0).
        foreach (range(5, 0) as $mesesAtras) {
            // No mês atual não dá para entrar um carro "amanhã".
            $ultimoDia = $mesesAtras === 0 ? today()->day - 1 : 20;

            foreach (range(1, fake()->numberBetween(3, 7)) as $i) {
                $entrada = today()->startOfMonth()->subMonths($mesesAtras)->addDays(fake()->numberBetween(0, $ultimoDia));

                $this->criarOrdem([
                    'veiculo_id' => fake()->randomElement($veiculos),
                    'mecanico_id' => fake()->randomElement($mecanicos),
                    'status' => StatusOs::Concluida,
                    'data_entrada' => $entrada,
                    'data_saida' => $entrada->copy()->addDays(fake()->numberBetween(0, 4))->min(today()),
                ], $servicos, $atendente, semApoio: [$joao->id]);
            }
        }
    }

    private function criarOrdem(array $dados, array $servicos, User $atendente, array $semApoio = []): OrdemServico
    {
        $ordem = OrdemServico::factory()->create($dados);

        $this->chamarApoio($ordem, $semApoio);

        // Quem pode ter executado: o responsável e o apoio.
        $equipe = $ordem->apoio()->pluck('mecanicos.id')->push($ordem->mecanico_id)->all();

        foreach (fake()->randomElements($servicos, fake()->numberBetween(1, 3)) as $servico) {
            $ordem->itens()->create([
                'servico_id' => $servico->id,
                // Só mão de obra tem executor.
                'mecanico_id' => $servico->tipo === TipoServico::Servico ? fake()->randomElement($equipe) : null,
                'quantidade' => fake()->numberBetween(1, 2),
                'preco_unitario' => $servico->preco,
            ]);
        }

        $ordem->recalcularTotal();

        // Um histórico coerente com o status sorteado.
        $ordem->registrarHistorico(null, StatusOs::Pendente, $atendente, 'Ordem aberta');

        if ($ordem->status !== StatusOs::Pendente) {
            $ordem->registrarHistorico(StatusOs::Pendente, $ordem->status, $ordem->mecanico->user);
        }

        $this->receber($ordem, $atendente);

        return $ordem;
    }

    /** Das concluídas, umas foram pagas, outras só em parte e outras ainda estão a receber. */
    private function receber(OrdemServico $ordem, User $atendente): void
    {
        if ($ordem->status !== StatusOs::Concluida || (float) $ordem->total <= 0) {
            return;
        }

        $sorteio = fake()->numberBetween(1, 10);

        // 60% quitadas, 20% parciais, 20% em aberto.
        $valor = match (true) {
            $sorteio <= 6 => (float) $ordem->total,
            $sorteio <= 8 => round((float) $ordem->total / 2, 2),
            default => 0,
        };

        if ($valor > 0) {
            $ordem->pagamentos()->create([
                'user_id' => $atendente->id,
                'valor' => $valor,
                'forma' => fake()->randomElement(FormaPagamento::cases()),
                'pago_em' => $ordem->data_saida,
            ]);
        }
    }

    /** Um carro com vários problemas chama outros especialistas. */
    private function chamarApoio(OrdemServico $ordem, array $naoChamar): void
    {
        $outros = Mecanico::whereNotIn('id', [$ordem->mecanico_id, ...$naoChamar])->pluck('id');

        if ($outros->isNotEmpty() && fake()->boolean(35)) {
            $ordem->apoio()->sync($outros->random(min($outros->count(), fake()->numberBetween(1, 2)))->all());
        }
    }
}
