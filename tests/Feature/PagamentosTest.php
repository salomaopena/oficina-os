<?php

use App\Enums\CodigoPerfil;
use App\Enums\SituacaoPagamento;
use App\Enums\StatusOs;
use App\Models\Modelo;
use App\Models\OrdemServico;
use App\Models\Pagamento;
use App\Models\Servico;

beforeEach(fn () => Modelo::factory()->create());

/** Uma ordem aberta com um único item, para o total ser exatamente o que o teste quer. */
function ordemDe(float $total, array $dados = []): OrdemServico
{
    $ordem = umaOrdem($dados);
    $ordem->itens()->create([
        'servico_id' => Servico::factory()->create()->id, 'quantidade' => 1, 'preco_unitario' => $total,
    ]);

    return $ordem->fresh();
}

/** Envia o formulário de pagamento, com valores razoáveis que o teste pode trocar. */
function receber($teste, OrdemServico $ordem, array $dados = [])
{
    return $teste->post("/ordens/{$ordem->getRouteKey()}/pagamentos", [
        'valor' => '50,00', 'forma' => 'pix', 'pago_em' => today()->toDateString(), ...$dados,
    ]);
}

describe('receber', function () {
    it('registra um pagamento parcial e deixa a ordem "Parcial"', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $ordem = ordemDe(200);

        receber($this, $ordem)->assertSessionHasNoErrors();

        $ordem->refresh();

        expect($ordem->totalPago())->toBe(50.0)
            ->and($ordem->saldo())->toBe(150.0)
            ->and($ordem->situacaoDoPagamento())->toBe(SituacaoPagamento::Parcial)
            ->and($ordem->pagamentos->sole()->user_id)->toBe($atendente->id)
            ->and($ordem->historico->last()->observacao)->toContain('Pagamento de')->toContain('Pix');
    });

    it('entende o valor digitado no formato brasileiro', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = ordemDe(1234.56);

        receber($this, $ordem, ['valor' => '1.234,56'])->assertSessionHasNoErrors();

        expect($ordem->fresh()->situacaoDoPagamento())->toBe(SituacaoPagamento::Quitado);
    });

    it('quita em dois pagamentos, sem erro de centavo', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = ordemDe(0.30);

        receber($this, $ordem, ['valor' => '0,10'])->assertSessionHasNoErrors();
        receber($this, $ordem, ['valor' => '0,20'])->assertSessionHasNoErrors();

        expect($ordem->fresh()->situacaoDoPagamento())->toBe(SituacaoPagamento::Quitado);

        receber($this, $ordem, ['valor' => '0,01'])->assertSessionHas('erro');
    });

    it('recusa passar do saldo e não grava nada', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = ordemDe(100);

        receber($this, $ordem, ['valor' => '100,01'])->assertSessionHas('erro');

        expect(Pagamento::count())->toBe(0);
    });

    it('recusa pagamento de ordem cancelada', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = ordemDe(100, ['status' => StatusOs::Cancelada, 'data_saida' => today()]);

        receber($this, $ordem)->assertSessionHas('erro');

        expect(Pagamento::count())->toBe(0);
    });

    it('valida o formulário', function (array $dados, string $campo) {
        entrarComo(CodigoPerfil::Atendente);

        receber($this, ordemDe(500), $dados)->assertSessionHasErrors($campo);

        expect(Pagamento::count())->toBe(0);
    })->with([
        'valor zero' => [['valor' => '0'], 'valor'],
        'valor negativo' => [['valor' => '-10,00'], 'valor'],
        'valor em texto' => [['valor' => 'cem'], 'valor'],
        'três casas decimais' => [['valor' => '10,555'], 'valor'],
        'forma inventada' => [['forma' => 'fiado'], 'forma'],
        'data no futuro' => [['pago_em' => '2999-01-01'], 'pago_em'],
    ]);

    it('só a equipe recebe', function (CodigoPerfil $perfil, int $resposta) {
        entrarComo($perfil);

        receber($this, ordemDe(100))->assertStatus($resposta);
    })->with([
        'administrador' => [CodigoPerfil::Admin, 302],
        'atendente' => [CodigoPerfil::Atendente, 302],
        'mecânico' => [CodigoPerfil::Mecanico, 403],
        'cliente' => [CodigoPerfil::Cliente, 403],
    ]);
});

describe('estornar', function () {
    it('o administrador estorna: o pagamento deixa de contar, mas fica no banco', function () {
        entrarComo(CodigoPerfil::Admin);
        $ordem = ordemDe(100);
        receber($this, $ordem, ['valor' => '100,00']);
        $pagamento = $ordem->pagamentos()->sole();

        $this->delete("/ordens/{$ordem->getRouteKey()}/pagamentos/{$pagamento->getRouteKey()}")->assertSessionHas('sucesso');

        $ordem->refresh();

        expect($ordem->situacaoDoPagamento())->toBe(SituacaoPagamento::EmAberto)
            ->and(Pagamento::withTrashed()->count())->toBe(1)
            ->and($ordem->historico->last()->observacao)->toContain('estornado');
    });

    it('o atendente não estorna', function () {
        $ordem = ordemDe(100);
        $this->actingAs(usuarioCom(CodigoPerfil::Atendente));
        receber($this, $ordem);
        $pagamento = $ordem->pagamentos()->sole();

        $this->delete("/ordens/{$ordem->getRouteKey()}/pagamentos/{$pagamento->getRouteKey()}")->assertForbidden();

        expect($ordem->pagamentos()->count())->toBe(1);
    });

    it('não estorna o pagamento de outra ordem pelo endereço', function () {
        entrarComo(CodigoPerfil::Admin);
        $minha = ordemDe(100);
        $outra = ordemDe(100);
        receber($this, $outra);
        $daOutra = $outra->pagamentos()->sole();

        $this->delete("/ordens/{$minha->getRouteKey()}/pagamentos/{$daOutra->getRouteKey()}")->assertNotFound();

        expect($outra->pagamentos()->count())->toBe(1);
    });
});

describe('o dinheiro protege a ordem', function () {
    it('não cancela uma ordem que já recebeu pagamento', function () {
        $admin = entrarComo(CodigoPerfil::Admin);
        $ordem = ordemDe(100);
        receber($this, $ordem);

        $this->patch("/ordens/{$ordem->getRouteKey()}/status", ['status' => 'cancelada', 'observacao' => 'Desistiu'])
            ->assertSessionHas('erro');

        expect($ordem->fresh()->status)->toBe(StatusOs::Pendente);

        // Estornado o pagamento, cancelar volta a ser possível.
        $this->delete("/ordens/{$ordem->getRouteKey()}/pagamentos/{$ordem->pagamentos()->sole()->getRouteKey()}");
        $this->patch("/ordens/{$ordem->getRouteKey()}/status", ['status' => 'cancelada', 'observacao' => 'Desistiu'])
            ->assertSessionHasNoErrors();

        expect($ordem->fresh()->status)->toBe(StatusOs::Cancelada);
    });

    it('não remove um item se o total ficaria abaixo do que já foi pago', function () {
        entrarComo(CodigoPerfil::Admin);
        $ordem = ordemDe(100);
        receber($this, $ordem, ['valor' => '80,00']);

        $this->delete("/ordens/{$ordem->getRouteKey()}/itens/{$ordem->itens()->sole()->getRouteKey()}")->assertSessionHas('erro');

        expect($ordem->itens()->count())->toBe(1);
    });
});

describe('quem vê o dinheiro', function () {
    it('a equipe vê os pagamentos e quem recebeu', function () {
        $ordem = ordemDe(100);
        $atendente = usuarioCom(CodigoPerfil::Atendente);
        $atendente->update(['name' => 'Recebedora Rita']);
        $this->actingAs($atendente);
        receber($this, $ordem);

        $this->get("/ordens/{$ordem->getRouteKey()}")->assertSee('Pagamentos')->assertSee('recebido por Recebedora Rita');
        $this->get('/ordens')->assertSee('Parcial');
    });

    it('o dono do carro vê os pagamentos, sem o nome de quem recebeu', function () {
        $ordem = ordemDe(100);
        $dono = usuarioCom(CodigoPerfil::Cliente);
        $ordem->update(['cliente_id' => $dono->cliente->id]);
        $ordem->pagamentos()->create([
            'user_id' => usuarioCom(CodigoPerfil::Atendente)->id, 'valor' => 40, 'forma' => 'pix', 'pago_em' => today(),
        ]);

        $this->actingAs($dono)->get("/ordens/{$ordem->getRouteKey()}")
            ->assertOk()->assertSee('Pagamentos')->assertDontSee('recebido por')
            ->assertDontSee('Receber')->assertDontSee('Estornar');
    });

    it('o mecânico não vê a parte do dinheiro', function () {
        $mecanico = usuarioCom(CodigoPerfil::Mecanico);
        $ordem = ordemDe(100, ['mecanico_id' => $mecanico->mecanico->id]);

        $this->actingAs($mecanico)->get("/ordens/{$ordem->getRouteKey()}")->assertOk()->assertDontSee('Pagamentos');
    });
});
