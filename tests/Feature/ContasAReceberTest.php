<?php

use App\Enums\CodigoPerfil;
use App\Enums\FormaPagamento;
use App\Enums\StatusOs;
use App\Models\Modelo;
use App\Models\OrdemServico;
use App\Models\Pagamento;
use App\Models\Servico;
use App\Relatorios\ContasAReceber;
use App\Relatorios\RelatorioDoPeriodo;

beforeEach(fn () => Modelo::factory()->create());

/** Uma ordem concluída com o total e o que já foi pago. $diasAtras diz há quanto tempo o carro saiu. */
function concluidaComSaldo(float $total, float $pago = 0, int $diasAtras = 0, array $dados = []): OrdemServico
{
    $ordem = umaOrdem(['status' => StatusOs::Concluida, 'data_saida' => today()->subDays($diasAtras), ...$dados]);
    $ordem->itens()->create(['servico_id' => Servico::factory()->create()->id, 'quantidade' => 1, 'preco_unitario' => $total]);

    if ($pago > 0) {
        Pagamento::factory()->create(['ordem_servico_id' => $ordem->id, 'valor' => $pago, 'pago_em' => today()]);
    }

    return $ordem->fresh();
}

describe('contas a receber', function () {
    it('soma só o que falta, e uma ordem quitada não entra', function () {
        concluidaComSaldo(200, 50);
        concluidaComSaldo(100);
        concluidaComSaldo(300, 300);

        $resumo = (new ContasAReceber)->resumo();

        expect($resumo['total'])->toBe(250.0)->and($resumo['quantidade'])->toBe(2);
    });

    it('ignora ordens abertas e canceladas', function () {
        concluidaComSaldo(100, 0, 0, ['status' => StatusOs::Cancelada]);
        $aberta = umaOrdem(['status' => StatusOs::EmAndamento]);
        $aberta->itens()->create(['servico_id' => Servico::factory()->create()->id, 'quantidade' => 1, 'preco_unitario' => 500]);

        expect((new ContasAReceber)->ordens())->toHaveCount(0);
    });

    it('um pagamento estornado volta a ser dívida', function () {
        $ordem = concluidaComSaldo(100, 100);
        expect((new ContasAReceber)->resumo()['total'])->toBe(0.0);

        $ordem->pagamentos()->first()->delete();

        expect((new ContasAReceber)->resumo()['total'])->toBe(100.0);
    });

    it('não confunde centavos: 0,10 + 0,20 quita 0,30', function () {
        $ordem = concluidaComSaldo(0.30);
        Pagamento::factory()->create(['ordem_servico_id' => $ordem->id, 'valor' => 0.10]);
        Pagamento::factory()->create(['ordem_servico_id' => $ordem->id, 'valor' => 0.20]);

        expect((new ContasAReceber)->ordens())->toHaveCount(0);
    });

    it('separa a dívida por idade, com os limites nos dias certos', function () {
        concluidaComSaldo(10, 0, 0);
        concluidaComSaldo(20, 0, 30);
        concluidaComSaldo(40, 0, 31);
        concluidaComSaldo(80, 0, 60);
        concluidaComSaldo(160, 0, 61);

        expect((new ContasAReceber)->resumo()['faixas'])->toBe([
            'Até 30 dias' => 30.0, '31 a 60 dias' => 120.0, 'Mais de 60 dias' => 160.0,
        ]);
    });

    it('agrupa por cliente, do que mais deve para o que menos deve', function () {
        $ana = usuarioCom(CodigoPerfil::Cliente);
        $bia = usuarioCom(CodigoPerfil::Cliente);
        concluidaComSaldo(100, 0, 0, ['cliente_id' => $ana->cliente->id]);
        concluidaComSaldo(500, 0, 0, ['cliente_id' => $bia->cliente->id]);
        concluidaComSaldo(50, 0, 0, ['cliente_id' => $ana->cliente->id]);

        $linhas = (new ContasAReceber)->porCliente();

        expect($linhas->pluck('cliente')->all())->toBe([$bia->name, $ana->name])
            ->and($linhas->pluck('total')->all())->toBe([500.0, 150.0])
            ->and($linhas[1]['ordens'])->toBe(2);
    });
});

describe('a tela e o painel', function () {
    it('mostra a dívida só ao administrador', function () {
        concluidaComSaldo(120);

        foreach ([CodigoPerfil::Atendente, CodigoPerfil::Mecanico, CodigoPerfil::Cliente] as $perfil) {
            entrarComo($perfil);
            $this->get('/receber')->assertForbidden();
        }

        entrarComo(CodigoPerfil::Admin);
        $this->get('/receber')->assertOk()->assertSee('Contas a receber')->assertSee('120,00');
    });

    it('o cartão "A receber" do painel é só do administrador', function () {
        concluidaComSaldo(120);

        entrarComo(CodigoPerfil::Atendente);
        $this->get('/')->assertOk()->assertDontSee('A receber');

        entrarComo(CodigoPerfil::Admin);
        $this->get('/')->assertOk()->assertSee('A receber');
    });

    it('sem dívida, diz que ninguém deve', function () {
        entrarComo(CodigoPerfil::Admin);

        $this->get('/receber')->assertOk()->assertSee('Ninguém está devendo');
    });
});

describe('recebido no período', function () {
    it('conta pela data do pagamento, por forma, e ignora estorno', function () {
        $ordem = concluidaComSaldo(500);
        Pagamento::factory()->create(['ordem_servico_id' => $ordem->id, 'valor' => 100, 'forma' => FormaPagamento::Pix, 'pago_em' => today()]);
        Pagamento::factory()->create(['ordem_servico_id' => $ordem->id, 'valor' => 50, 'forma' => FormaPagamento::Dinheiro, 'pago_em' => today()]);
        Pagamento::factory()->create(['ordem_servico_id' => $ordem->id, 'valor' => 30, 'forma' => FormaPagamento::Pix, 'pago_em' => today()]);
        Pagamento::factory()->create(['ordem_servico_id' => $ordem->id, 'valor' => 999, 'forma' => FormaPagamento::Pix, 'pago_em' => today()->subMonths(2)]);
        Pagamento::factory()->create(['ordem_servico_id' => $ordem->id, 'valor' => 777, 'forma' => FormaPagamento::Pix, 'pago_em' => today()])->delete();

        $recebido = (new RelatorioDoPeriodo(today(), today()))->recebido();

        expect($recebido['total'])->toBe(180.0)
            ->and($recebido['porForma']->all())->toBe([
                ['forma' => 'Pix', 'total' => 130.0],
                ['forma' => 'Dinheiro', 'total' => 50.0],
            ]);
    });

    it('aparece no relatório', function () {
        $ordem = concluidaComSaldo(500);
        Pagamento::factory()->create(['ordem_servico_id' => $ordem->id, 'valor' => 123, 'pago_em' => today()]);

        entrarComo(CodigoPerfil::Admin);
        $this->get('/relatorios')->assertOk()->assertSee('Recebido no período')->assertSee('123,00');
    });
});
