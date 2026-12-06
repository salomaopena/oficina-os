<?php

use App\Enums\CodigoPerfil;
use App\Models\Servico;

describe('a página pública', function () {
    it('o visitante vê a apresentação da oficina, sem ser mandado para o login', function () {
        config(['oficina.nome' => 'Auto Mecânica Silva', 'oficina.telefone' => '(11) 4002-8922', 'oficina.endereco' => 'Av. Brasil, 500']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Auto Mecânica Silva')
            ->assertSee('(11) 4002-8922')
            ->assertSee('Av. Brasil, 500')
            ->assertSee('Entrar')
            ->assertSee('Como funciona');
    });

    it('lista os serviços ativos, sem preço, e não mostra peças nem serviços inativos', function () {
        Servico::factory()->create(['nome' => 'Alinhamento a laser', 'preco' => 123.45, 'ativo' => true]);
        Servico::factory()->create(['nome' => 'Serviço aposentado', 'ativo' => false]);
        Servico::factory()->peca(estoque: 5)->create(['nome' => 'Vela secreta']);

        $this->get('/')
            ->assertSee('Alinhamento a laser')
            ->assertDontSee('123,45')
            ->assertDontSee('Serviço aposentado')
            ->assertDontSee('Vela secreta');
    });

    it('quem já entrou vê o painel no mesmo endereço', function () {
        entrarComo(CodigoPerfil::Atendente);

        $this->get('/')->assertOk()->assertSee('Dashboard')->assertDontSee('Como funciona');
    });

    it('é indexável e descreve a si mesma', function () {
        $this->get('/')
            ->assertSee('<meta name="description"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@context":"https://schema.org"', false)
            ->assertSee('"@type":"AutoRepair"', false);
    });

    it('as telas do sistema continuam exigindo login', function () {
        $this->get('/ordens')->assertRedirect(route('login'));
        $this->get('/receber')->assertRedirect(route('login'));
    });

    it('não vaza dados de ninguém: nem clientes, nem ordens, nem valores', function () {
        $ordem = umaOrdem();

        $this->get('/')
            ->assertDontSee($ordem->cliente->user->name)
            ->assertDontSee($ordem->veiculo->placa)
            ->assertDontSee($ordem->cliente->user->email);
    });
});
