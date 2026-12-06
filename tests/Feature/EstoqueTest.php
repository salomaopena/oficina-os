<?php

use App\Enums\CodigoPerfil;
use App\Enums\TipoMovimentacao;
use App\Models\Modelo;
use App\Models\MovimentacaoEstoque;
use App\Models\Servico;

beforeEach(function () {
    Modelo::factory()->create();
    $this->ordem = umaOrdem();
});

/** O número guardado na peça tem de ser a soma do livro. */
function livroBate(Servico $peca): bool
{
    return $peca->fresh()->estoque === (int) $peca->movimentacoes()->sum('quantidade');
}

describe('o livro acompanha as ordens', function () {
    it('lançar uma peça anota a saída, com a ordem e quem lançou', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $peca = Servico::factory()->peca(estoque: 10)->create();

        $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $peca->id, 'quantidade' => 3]);

        $linha = $peca->movimentacoes()->latest('id')->first();

        expect($linha)->tipo->toBe(TipoMovimentacao::Saida)
            ->quantidade->toBe(-3)
            ->saldo_apos->toBe(7)
            ->ordem_servico_id->toBe($this->ordem->id)
            ->user_id->toBe($atendente->id)
            ->and(livroBate($peca))->toBeTrue();
    });

    it('remover o item anota a devolução', function () {
        entrarComo(CodigoPerfil::Atendente);
        $peca = Servico::factory()->peca(estoque: 10)->create();
        $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $peca->id, 'quantidade' => 4]);

        $this->delete("/ordens/{$this->ordem->getRouteKey()}/itens/{$this->ordem->itens()->sole()->getRouteKey()}");

        expect($peca->movimentacoes()->latest('id')->first())->tipo->toBe(TipoMovimentacao::Devolucao)->quantidade->toBe(4)
            ->and($peca->fresh()->estoque)->toBe(10)
            ->and(livroBate($peca))->toBeTrue();
    });

    it('cancelar a ordem devolve cada peça e anota no livro', function () {
        entrarComo(CodigoPerfil::Admin);
        $a = Servico::factory()->peca(estoque: 5)->create();
        $b = Servico::factory()->peca(estoque: 8)->create();
        $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $a->id, 'quantidade' => 2]);
        $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $b->id, 'quantidade' => 3]);

        $this->patch("/ordens/{$this->ordem->getRouteKey()}/status", ['status' => 'cancelada', 'observacao' => 'Desistiu'])
            ->assertSessionHasNoErrors();

        expect($a->fresh()->estoque)->toBe(5)
            ->and($b->fresh()->estoque)->toBe(8)
            ->and($a->movimentacoes()->where('tipo', TipoMovimentacao::Devolucao)->count())->toBe(1)
            ->and(livroBate($a))->toBeTrue()
            ->and(livroBate($b))->toBeTrue();
    });

    it('sem peças suficientes, nada é lançado nem anotado', function () {
        entrarComo(CodigoPerfil::Atendente);
        $peca = Servico::factory()->peca(estoque: 2)->create();
        $linhasAntes = MovimentacaoEstoque::count();

        $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $peca->id, 'quantidade' => 3])
            ->assertSessionHas('erro');

        expect(MovimentacaoEstoque::count())->toBe($linhasAntes)->and($peca->fresh()->estoque)->toBe(2);
    });

    it('serviço não tem livro', function () {
        entrarComo(CodigoPerfil::Atendente);
        $servico = Servico::factory()->create();

        $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $servico->id, 'quantidade' => 1]);

        expect(MovimentacaoEstoque::count())->toBe(0);
    });
});

describe('o cadastro da peça', function () {
    it('uma peça nova com estoque nasce com o saldo inicial', function () {
        $peca = Servico::factory()->peca(estoque: 12)->create();

        expect($peca->movimentacoes()->sole())->tipo->toBe(TipoMovimentacao::SaldoInicial)->quantidade->toBe(12)
            ->and(livroBate($peca))->toBeTrue();
    });

    it('uma peça sem estoque ainda não tem linha', function () {
        expect(Servico::factory()->peca(estoque: 0)->create()->movimentacoes()->count())->toBe(0);
    });

    it('editar a peça pelo cadastro não mexe no estoque', function () {
        entrarComo(CodigoPerfil::Admin);
        $peca = Servico::factory()->peca(estoque: 10)->create();

        $this->put("/servicos/{$peca->getRouteKey()}", [
            'nome' => $peca->nome, 'tipo' => 'peca', 'preco' => '60,00', 'estoque' => 999, 'ativo' => 1,
        ])->assertSessionHasNoErrors();

        expect($peca->fresh())->estoque->toBe(10)->preco->toBe('60.00');
    });
});

describe('entrada de compra', function () {
    it('soma ao estoque e anota quem registrou', function () {
        $admin = entrarComo(CodigoPerfil::Admin);
        $peca = Servico::factory()->peca(estoque: 5)->create();

        $this->post("/estoque/{$peca->getRouteKey()}/entrada", ['quantidade' => 20, 'observacao' => 'NF 123'])
            ->assertSessionHasNoErrors();

        expect($peca->fresh()->estoque)->toBe(25)
            ->and($peca->movimentacoes()->latest('id')->first())->tipo->toBe(TipoMovimentacao::Entrada)
            ->quantidade->toBe(20)->saldo_apos->toBe(25)->user_id->toBe($admin->id)->observacao->toBe('NF 123')
            ->and(livroBate($peca))->toBeTrue();
    });

    it('valida a quantidade', function (mixed $quantidade) {
        entrarComo(CodigoPerfil::Admin);
        $peca = Servico::factory()->peca(estoque: 5)->create();

        $this->post("/estoque/{$peca->getRouteKey()}/entrada", ['quantidade' => $quantidade])->assertSessionHasErrors('quantidade');

        expect($peca->fresh()->estoque)->toBe(5);
    })->with([0, -3, 'muitas', 1.5, '']);

    it('não aceita entrada para um serviço', function () {
        entrarComo(CodigoPerfil::Admin);
        $servico = Servico::factory()->create();

        $this->post("/estoque/{$servico->getRouteKey()}/entrada", ['quantidade' => 5])->assertSessionHas('erro');

        expect(MovimentacaoEstoque::count())->toBe(0);
    });
});

describe('contagem física', function () {
    it('lança só a diferença, para mais ou para menos', function (int $contado, int $esperado) {
        entrarComo(CodigoPerfil::Admin);
        $peca = Servico::factory()->peca(estoque: 10)->create();

        $this->post("/estoque/{$peca->getRouteKey()}/ajuste", ['contado' => $contado, 'motivo' => 'Inventário de dezembro'])
            ->assertSessionHasNoErrors();

        expect($peca->fresh()->estoque)->toBe($contado)
            ->and($peca->movimentacoes()->latest('id')->first())->tipo->toBe(TipoMovimentacao::Ajuste)->quantidade->toBe($esperado)
            ->and(livroBate($peca))->toBeTrue();
    })->with([
        'achou mais' => [14, 4],
        'achou menos' => [7, -3],
        'prateleira vazia' => [0, -10],
    ]);

    it('contagem igual ao sistema não lança nada', function () {
        entrarComo(CodigoPerfil::Admin);
        $peca = Servico::factory()->peca(estoque: 10)->create();
        $antes = $peca->movimentacoes()->count();

        $this->post("/estoque/{$peca->getRouteKey()}/ajuste", ['contado' => 10, 'motivo' => 'Conferência'])->assertSessionHas('sucesso');

        expect($peca->movimentacoes()->count())->toBe($antes);
    });

    it('exige o motivo e não aceita contagem negativa', function (array $dados, string $campo) {
        entrarComo(CodigoPerfil::Admin);
        $peca = Servico::factory()->peca(estoque: 10)->create();

        $this->post("/estoque/{$peca->getRouteKey()}/ajuste", $dados)->assertSessionHasErrors($campo);

        expect($peca->fresh()->estoque)->toBe(10);
    })->with([
        'sem motivo' => [['contado' => 3], 'motivo'],
        'motivo curto' => [['contado' => 3, 'motivo' => 'oi'], 'motivo'],
        'negativa' => [['contado' => -1, 'motivo' => 'Inventário'], 'contado'],
    ]);
});

describe('o livro não se rasura', function () {
    it('uma linha não pode ser alterada nem apagada', function () {
        $peca = Servico::factory()->peca(estoque: 10)->create();
        $linha = $peca->movimentacoes()->sole();

        expect(fn () => $linha->update(['quantidade' => 999]))->toThrow(LogicException::class)
            ->and(fn () => $linha->delete())->toThrow(LogicException::class);
    });

    it('o comando de conferência acusa quem foi mexido por fora', function () {
        $certa = Servico::factory()->peca(estoque: 10)->create();
        $mexida = Servico::factory()->peca(estoque: 10)->create(['nome' => 'Peça Mexida']);

        $this->artisan('oficina:conferir-estoque')->assertSuccessful();

        // Alguém editou o número direto no banco, sem passar pelo livro.
        $mexida->forceFill(['estoque' => 99])->save();

        $this->artisan('oficina:conferir-estoque')->assertFailed()->expectsOutputToContain('Peça Mexida');
    });
});

describe('quem mexe no estoque', function () {
    it('só o administrador', function (CodigoPerfil $perfil, string $metodo, string $caminho, array $dados) {
        entrarComo($perfil);
        $peca = Servico::factory()->peca(estoque: 10)->create();

        $this->{$metodo}(str_replace('{id}', $peca->getRouteKey(), $caminho), $dados)->assertForbidden();

        expect($peca->fresh()->estoque)->toBe(10);
    })->with([CodigoPerfil::Atendente, CodigoPerfil::Mecanico, CodigoPerfil::Cliente])
        ->with([
            'ver' => ['get', '/estoque', []],
            'histórico' => ['get', '/estoque/{id}', []],
            'entrada' => ['post', '/estoque/{id}/entrada', ['quantidade' => 5]],
            'contagem' => ['post', '/estoque/{id}/ajuste', ['contado' => 0, 'motivo' => 'Sumiu tudo']],
        ]);

    it('lista as peças e o histórico', function () {
        entrarComo(CodigoPerfil::Admin);
        $peca = Servico::factory()->peca(estoque: 7)->create(['nome' => 'Vela de ignição']);
        Servico::factory()->create(['nome' => 'Alinhamento da direção']);

        $this->get('/estoque')->assertOk()->assertSee('Vela de ignição')->assertDontSee('Alinhamento da direção');
        $this->get("/estoque/{$peca->getRouteKey()}")->assertOk()->assertSee('Saldo inicial')->assertSee('+7');
    });

    it('o histórico de um serviço não existe', function () {
        entrarComo(CodigoPerfil::Admin);

        $this->get('/estoque/'.Servico::factory()->create()->getRouteKey())->assertNotFound();
    });
});
