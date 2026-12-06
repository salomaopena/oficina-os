<?php

use App\Enums\CodigoPerfil;
use App\Enums\Nivel;
use App\Enums\StatusOs;
use App\Models\Especialidade;
use App\Models\Modelo;
use App\Models\OrdemServico;
use App\Models\Perfil;
use App\Models\Servico;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Testes de Feature usam o Laravel inteiro e um banco novo a cada teste.
| Testes de Unit são só PHP: rápidos, sem banco.
*/
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

/** Cria um usuário com os perfis pedidos (e os dados de cliente/mecânico que o perfil exige). */
function usuarioCom(CodigoPerfil ...$perfis): User
{
    $usuario = User::factory()->create();

    foreach ($perfis as $perfil) {
        $registro = Perfil::firstOrCreate(['codigo' => $perfil->value], ['nome' => $perfil->nome()]);
        $usuario->perfis()->attach($registro, ['inicio' => today()]);
    }

    if (in_array(CodigoPerfil::Cliente, $perfis, true)) {
        $usuario->cliente()->create();
    }

    if (in_array(CodigoPerfil::Mecanico, $perfis, true)) {
        $usuario->mecanico()->create([
            'especialidade_id' => Especialidade::firstOrCreate(['nome' => 'Geral'])->id,
            'nivel' => Nivel::Pleno,
            'hora_inicio' => '08:00',
            'hora_fim' => '18:00',
        ]);
    }

    return $usuario;
}

/** Entra no sistema como alguém com os perfis pedidos e devolve essa pessoa. */
function entrarComo(CodigoPerfil ...$perfis): User
{
    $usuario = usuarioCom(...$perfis);

    test()->actingAs($usuario);

    return $usuario;
}

/** Uma ordem pendente de verdade: com cliente, veículo e mecânico. Os dados podem ser trocados. */
function umaOrdem(array $dados = []): OrdemServico
{
    if (! isset($dados['mecanico_id'])) {
        $dados['mecanico_id'] = usuarioCom(CodigoPerfil::Mecanico)->mecanico->id;
    }

    // O veículo sorteia um modelo que já exista: precisa haver um.
    Modelo::count() || Modelo::factory()->create();

    return OrdemServico::factory()->create([
        'status' => StatusOs::Pendente,
        'data_saida' => null,
        ...$dados,
    ]);
}

/** Uma ordem pendente com um serviço de 100 e uma peça de 50: total 250. */
function ordemParaOrcar(array $dados = []): OrdemServico
{
    $ordem = umaOrdem($dados);
    $ordem->itens()->create(['servico_id' => Servico::factory()->create(['preco' => 200])->id, 'quantidade' => 1, 'preco_unitario' => 200]);
    $ordem->itens()->create(['servico_id' => Servico::factory()->create(['preco' => 25])->id, 'quantidade' => 2, 'preco_unitario' => 25]);

    return $ordem->fresh();
}
