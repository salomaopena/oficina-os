<?php

use App\Enums\CodigoPerfil;
use App\Models\Modelo;
use App\Models\Veiculo;

beforeEach(function () {
    Modelo::factory()->create();

    // Um cliente com um carro e uma ordem; e outro cliente, com outra.
    $this->dono = usuarioCom(CodigoPerfil::Cliente);
    $this->meuCarro = Veiculo::factory()->create(['cliente_id' => $this->dono->cliente->id, 'placa' => 'AAA1A11']);
    $this->minhaOrdem = umaOrdem(['veiculo_id' => $this->meuCarro->id]);

    $this->outraOrdem = umaOrdem(['veiculo_id' => Veiculo::factory()->create(['placa' => 'ZZZ9Z99'])->id]);
});

describe('o cliente', function () {
    it('vê só as ordens dele na lista', function () {
        $this->actingAs($this->dono)->get('/ordens')
            ->assertOk()
            ->assertSee('AAA1A11')
            ->assertDontSee('ZZZ9Z99');
    });

    it('abre a própria ordem, mas não a dos outros', function () {
        $this->actingAs($this->dono);

        $this->get("/ordens/{$this->minhaOrdem->getRouteKey()}")->assertOk();
        $this->get("/ordens/{$this->outraOrdem->getRouteKey()}")->assertForbidden();
    });

    it('não vê as anotações internas, nem no código da página', function () {
        $this->actingAs(usuarioCom(CodigoPerfil::Admin))
            ->post("/ordens/{$this->minhaOrdem->getRouteKey()}/anotacoes", ['anotacao' => 'Cliente reclama de tudo']);

        $this->actingAs($this->dono)->get("/ordens/{$this->minhaOrdem->getRouteKey()}")
            ->assertOk()
            ->assertDontSee('Cliente reclama de tudo')
            ->assertDontSee('Anotar');
    });

    it('não vê o quadro, os relatórios nem os cadastros', function (string $endereco) {
        $this->actingAs($this->dono)->get($endereco)->assertForbidden();
    })->with(['/ordens/quadro', '/relatorios', '/clientes', '/servicos', '/mecanicos', '/usuarios', '/lixeira']);
});

describe('o mecânico', function () {
    it('vê só as ordens em que trabalha', function () {
        $mecanico = usuarioCom(CodigoPerfil::Mecanico);
        $minha = umaOrdem(['mecanico_id' => $mecanico->mecanico->id, 'veiculo_id' => Veiculo::factory()->create(['placa' => 'MEC1A11'])->id]);

        $this->actingAs($mecanico)->get('/ordens')
            ->assertSee('MEC1A11')
            ->assertDontSee('ZZZ9Z99')
            ->assertDontSee('AAA1A11');

        $this->get("/ordens/{$this->outraOrdem->getRouteKey()}")->assertForbidden();
        $this->get("/ordens/{$minha->getRouteKey()}")->assertOk();
    });

    it('também vê as ordens em que está como apoio', function () {
        $mecanico = usuarioCom(CodigoPerfil::Mecanico);
        $apoio = umaOrdem(['veiculo_id' => Veiculo::factory()->create(['placa' => 'APO1A11'])->id]);
        $apoio->apoio()->attach($mecanico->mecanico->id);

        $this->actingAs($mecanico)->get('/ordens')
            ->assertSee('APO1A11')
            ->assertDontSee('ZZZ9Z99');

        $this->get("/ordens/{$apoio->getRouteKey()}")->assertOk();
        $this->get("/ordens/{$this->outraOrdem->getRouteKey()}")->assertForbidden();
        $this->get('/ordens/quadro')->assertOk()->assertSee('APO1A11')->assertDontSee('ZZZ9Z99');
    });

    it('vê as anotações das ordens dele e pode anotar', function () {
        $mecanico = usuarioCom(CodigoPerfil::Mecanico);
        $ordem = umaOrdem(['mecanico_id' => $mecanico->mecanico->id]);

        $this->actingAs($mecanico)->post("/ordens/{$ordem->getRouteKey()}/anotacoes", ['anotacao' => 'Peça pedida'])
            ->assertSessionHasNoErrors();

        $this->get("/ordens/{$ordem->getRouteKey()}")->assertSee('Peça pedida');
    });
});

describe('a equipe', function () {
    it('o atendente vê todas as ordens', function () {
        $this->actingAs(usuarioCom(CodigoPerfil::Atendente))->get('/ordens')
            ->assertSee('AAA1A11')
            ->assertSee('ZZZ9Z99');
    });

    it('o atendente vê o quadro e não vê relatórios nem faturamento', function () {
        $this->actingAs(usuarioCom(CodigoPerfil::Atendente));

        $this->get('/ordens/quadro')->assertOk();
        $this->get('/relatorios')->assertForbidden();
    });

    it('a anotação exige texto e tem limite', function (string $texto) {
        $this->actingAs(usuarioCom(CodigoPerfil::Admin))
            ->post("/ordens/{$this->minhaOrdem->getRouteKey()}/anotacoes", ['anotacao' => $texto])
            ->assertSessionHasErrors('anotacao');
    })->with(['vazia' => '', 'comprida demais' => str_repeat('a', 256)]);
});
