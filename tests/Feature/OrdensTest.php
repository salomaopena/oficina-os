<?php

use App\Enums\CodigoPerfil;
use App\Enums\StatusOs;
use App\Models\Cliente;
use App\Models\Modelo;
use App\Models\OrdemServico;
use App\Models\Veiculo;

/** Os dados de um formulário de abertura que a equipe preencheria direito. */
function dadosDeAbertura(array $trocar = []): array
{
    $veiculo = Veiculo::factory()->create();
    $mecanico = usuarioCom(CodigoPerfil::Mecanico)->mecanico;

    return [
        'cliente_id' => $veiculo->cliente_id,
        'veiculo_id' => $veiculo->id,
        'mecanico_id' => $mecanico->id,
        'data_entrada' => today()->toDateString(),
        'observacoes' => 'Barulho na roda dianteira',
        ...$trocar,
    ];
}

/** Cria N mecânicos e devolve os ids deles. */
function variosMecanicos(int $quantos): array
{
    return collect(range(1, $quantos))
        ->map(fn () => usuarioCom(CodigoPerfil::Mecanico)->mecanico->id)
        ->all();
}

beforeEach(fn () => Modelo::factory()->create());

describe('abrir uma ordem', function () {
    it('nasce pendente, mesmo que o formulário peça outra coisa', function () {
        entrarComo(CodigoPerfil::Atendente);

        $this->post('/ordens', dadosDeAbertura(['status' => 'concluida']))->assertSessionHasNoErrors();

        expect(OrdemServico::sole()->status)->toBe(StatusOs::Pendente);
    });

    it('só a equipe abre', function (CodigoPerfil $perfil, int $resposta) {
        entrarComo($perfil);

        $this->post('/ordens', dadosDeAbertura())->assertStatus($resposta);
    })->with([
        'administrador' => [CodigoPerfil::Admin, 302],
        'atendente' => [CodigoPerfil::Atendente, 302],
        'mecânico' => [CodigoPerfil::Mecanico, 403],
        'cliente' => [CodigoPerfil::Cliente, 403],
    ]);

    it('recusa um veículo que não é do cliente escolhido', function () {
        entrarComo(CodigoPerfil::Atendente);
        $dados = dadosDeAbertura();
        $dados['cliente_id'] = Cliente::factory()->create()->id; // outro cliente

        $this->post('/ordens', $dados)->assertSessionHasErrors('veiculo_id');

        expect(OrdemServico::count())->toBe(0);
    });

    it('recusa veículo inativo', function () {
        entrarComo(CodigoPerfil::Atendente);
        $dados = dadosDeAbertura();
        Veiculo::find($dados['veiculo_id'])->update(['ativo' => false]);

        $this->post('/ordens', $dados)->assertSessionHasErrors('veiculo_id');
    });

    it('recusa data no futuro', function () {
        entrarComo(CodigoPerfil::Atendente);

        $this->post('/ordens', dadosDeAbertura(['data_entrada' => today()->addDay()->toDateString()]))
            ->assertSessionHasErrors('data_entrada');
    });

    it('exige cada campo obrigatório', function (string $campo) {
        entrarComo(CodigoPerfil::Atendente);

        $this->post('/ordens', dadosDeAbertura([$campo => '']))->assertSessionHasErrors($campo);
    })->with(['cliente_id', 'veiculo_id', 'mecanico_id', 'data_entrada']);
});

describe('editar uma ordem', function () {
    it('troca o mecânico e o relato', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();
        $outro = usuarioCom(CodigoPerfil::Mecanico)->mecanico;

        $this->put("/ordens/{$ordem->getRouteKey()}", ['mecanico_id' => $outro->id, 'observacoes' => 'Novo relato'])
            ->assertSessionHasNoErrors();

        expect($ordem->fresh())->mecanico_id->toBe($outro->id)->observacoes->toBe('Novo relato');
    });

    it('não troca o cliente nem o status por este caminho', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();
        $clienteOriginal = $ordem->cliente_id;

        $this->put("/ordens/{$ordem->getRouteKey()}", [
            'mecanico_id' => $ordem->mecanico_id,
            'cliente_id' => Cliente::factory()->create()->id,
            'status' => 'concluida',
        ]);

        expect($ordem->fresh())->cliente_id->toBe($clienteOriginal)->status->toBe(StatusOs::Pendente);
    });

    it('não edita ordem encerrada', function (StatusOs $final) {
        entrarComo(CodigoPerfil::Admin);
        $ordem = umaOrdem(['status' => $final, 'data_saida' => today()]);

        $this->put("/ordens/{$ordem->getRouteKey()}", ['mecanico_id' => $ordem->mecanico_id])->assertForbidden();
    })->with([StatusOs::Concluida, StatusOs::Cancelada]);
});

describe('a equipe de mecânicos', function () {
    it('abre com um responsável e dois de apoio', function () {
        entrarComo(CodigoPerfil::Atendente);
        [$primeiro, $segundo] = variosMecanicos(2);

        $this->post('/ordens', dadosDeAbertura(['apoio' => [$primeiro, $segundo]]))->assertSessionHasNoErrors();

        $ordem = OrdemServico::sole();

        expect($ordem->apoio->pluck('id')->sort()->values()->all())->toBe([$primeiro, $segundo])
            ->and($ordem->equipe())->toHaveCount(3)
            ->and($ordem->equipe()->first()->id)->toBe($ordem->mecanico_id);
    });

    it('o apoio é opcional', function () {
        entrarComo(CodigoPerfil::Atendente);

        $this->post('/ordens', dadosDeAbertura())->assertSessionHasNoErrors();

        expect(OrdemServico::sole()->apoio)->toHaveCount(0);
    });

    it('recusa o responsável também como apoio', function () {
        entrarComo(CodigoPerfil::Atendente);
        $dados = dadosDeAbertura();
        $dados['apoio'] = [$dados['mecanico_id']];

        $this->post('/ordens', $dados)->assertSessionHasErrors('apoio.0');

        expect(OrdemServico::count())->toBe(0);
    });

    it('recusa mecânico repetido, inexistente ou excluído', function (string $caso) {
        entrarComo(CodigoPerfil::Atendente);
        [$bom] = variosMecanicos(1);
        $excluido = usuarioCom(CodigoPerfil::Mecanico)->mecanico;
        $excluido->delete();

        $apoio = match ($caso) {
            'repetido' => [$bom, $bom],
            'inexistente' => [999999],
            'excluído' => [$excluido->id],
        };

        $this->post('/ordens', dadosDeAbertura(['apoio' => $apoio]))->assertSessionHasErrors();

        expect(OrdemServico::count())->toBe(0);
    })->with(['repetido', 'inexistente', 'excluído']);

    it('limita a quatro mecânicos de apoio', function () {
        entrarComo(CodigoPerfil::Atendente);

        $this->post('/ordens', dadosDeAbertura(['apoio' => variosMecanicos(5)]))->assertSessionHasErrors('apoio');
    });

    it('recusa um apoio que não é uma lista', function () {
        entrarComo(CodigoPerfil::Atendente);

        $this->post('/ordens', dadosDeAbertura(['apoio' => 'qualquer coisa']))->assertSessionHasErrors('apoio');
    });

    it('ao editar, a lista marcada passa a ser a equipe', function () {
        entrarComo(CodigoPerfil::Atendente);
        [$fica, $sai, $entra] = variosMecanicos(3);
        $ordem = umaOrdem();
        $ordem->apoio()->attach([$fica, $sai]);

        $this->put("/ordens/{$ordem->getRouteKey()}", ['mecanico_id' => $ordem->mecanico_id, 'apoio' => [$fica, $entra]])
            ->assertSessionHasNoErrors();

        expect($ordem->apoio()->pluck('mecanicos.id')->sort()->values()->all())->toBe([$fica, $entra]);
    });

    it('ao editar sem marcar ninguém, o apoio é esvaziado', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();
        $ordem->apoio()->attach(variosMecanicos(2));

        // Caixa desmarcada não manda o campo: a ausência também é uma resposta.
        $this->put("/ordens/{$ordem->getRouteKey()}", ['mecanico_id' => $ordem->mecanico_id])->assertSessionHasNoErrors();

        expect($ordem->apoio()->count())->toBe(0);
    });

    it('uma edição recusada não muda nada, nem o relato', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem(['observacoes' => 'Relato original']);
        [$apoio] = variosMecanicos(1);
        $ordem->apoio()->attach($apoio);

        $this->put("/ordens/{$ordem->getRouteKey()}", [
            'mecanico_id' => $ordem->mecanico_id,
            'observacoes' => 'Relato novo',
            'apoio' => [999999],
        ])->assertSessionHasErrors('apoio.0');

        expect($ordem->fresh()->observacoes)->toBe('Relato original')
            ->and($ordem->apoio()->count())->toBe(1);
    });

    it('a ordem mostra o responsável e o apoio com a especialidade', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();
        $apoio = usuarioCom(CodigoPerfil::Mecanico);
        $apoio->update(['name' => 'Eletricista Eduardo']);
        $ordem->apoio()->attach($apoio->mecanico->id);

        $this->get("/ordens/{$ordem->getRouteKey()}")->assertOk()
            ->assertSee('Mecânico responsável')
            ->assertSee('Apoio')
            ->assertSee('Eletricista Eduardo');
    });
});
