<?php

use App\Enums\CodigoPerfil;
use App\Enums\StatusOs;
use App\Models\Modelo;
use App\Models\Servico;

beforeEach(function () {
    Modelo::factory()->create();
    $this->ordem = umaOrdem();
});

it('lança uma peça, tira do estoque e soma no total', function () {
    entrarComo(CodigoPerfil::Atendente);
    $filtro = Servico::factory()->peca(estoque: 10, preco: 45)->create();

    $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $filtro->id, 'quantidade' => 3])
        ->assertSessionHasNoErrors();

    expect($filtro->fresh()->estoque)->toBe(7)
        ->and($this->ordem->fresh()->total)->toBe('135.00');
});

it('serviço não tem estoque para gastar', function () {
    entrarComo(CodigoPerfil::Atendente);
    $servico = Servico::factory()->create(['preco' => 80]);

    $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $servico->id, 'quantidade' => 2]);

    expect($servico->fresh()->estoque)->toBeNull()
        ->and($this->ordem->fresh()->total)->toBe('160.00');
});

it('recusa quando falta estoque e não mexe em nada', function () {
    entrarComo(CodigoPerfil::Atendente);
    $pastilha = Servico::factory()->peca(estoque: 2)->create();

    $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $pastilha->id, 'quantidade' => 3])
        ->assertSessionHas('erro');

    expect($pastilha->fresh()->estoque)->toBe(2)
        ->and($this->ordem->itens()->count())->toBe(0);
});

it('usa o preço do catálogo, mesmo que o formulário envie outro', function () {
    entrarComo(CodigoPerfil::Atendente);
    $servico = Servico::factory()->create(['preco' => 100]);

    $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", [
        'servico_id' => $servico->id, 'quantidade' => 1, 'preco_unitario' => 1,
    ]);

    expect($this->ordem->itens()->sole()->preco_unitario)->toBe('100.00');
});

it('congela o preço: mudar o catálogo depois não muda a ordem', function () {
    entrarComo(CodigoPerfil::Atendente);
    $servico = Servico::factory()->create(['preco' => 100]);
    $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $servico->id, 'quantidade' => 1]);

    $servico->update(['preco' => 999]);

    expect($this->ordem->fresh()->total)->toBe('100.00');
});

it('soma a quantidade quando o mesmo item é lançado de novo', function () {
    entrarComo(CodigoPerfil::Atendente);
    $servico = Servico::factory()->create();

    $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $servico->id, 'quantidade' => 1]);
    $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $servico->id, 'quantidade' => 2]);

    expect($this->ordem->itens()->sole()->quantidade)->toBe(3);
});

it('devolve a peça ao estoque quando o item é removido', function () {
    entrarComo(CodigoPerfil::Atendente);
    $peca = Servico::factory()->peca(estoque: 10)->create();
    $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $peca->id, 'quantidade' => 4]);
    $item = $this->ordem->itens()->sole();

    $this->delete("/ordens/{$this->ordem->getRouteKey()}/itens/{$item->getRouteKey()}");

    expect($peca->fresh()->estoque)->toBe(10)
        ->and($this->ordem->fresh()->total)->toBe('0.00');
});

it('não apaga o item de OUTRA ordem trocando o número no endereço', function () {
    entrarComo(CodigoPerfil::Atendente);
    $servico = Servico::factory()->create();
    $outra = umaOrdem();
    $outra->itens()->create(['servico_id' => $servico->id, 'quantidade' => 1, 'preco_unitario' => 100]);
    $itemDaOutra = $outra->itens()->sole();

    $this->delete("/ordens/{$this->ordem->getRouteKey()}/itens/{$itemDaOutra->getRouteKey()}")->assertNotFound();

    expect($outra->itens()->count())->toBe(1);
});

it('valida a quantidade', function (mixed $quantidade) {
    entrarComo(CodigoPerfil::Atendente);
    $servico = Servico::factory()->create();

    $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $servico->id, 'quantidade' => $quantidade])
        ->assertSessionHasErrors('quantidade');
})->with(['zero' => 0, 'negativa' => -1, 'texto' => 'abc', 'vazia' => '']);

it('quem pode mexer nos itens', function (CodigoPerfil $perfil, int $resposta) {
    entrarComo($perfil);
    $servico = Servico::factory()->create();

    $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $servico->id, 'quantidade' => 1])
        ->assertStatus($resposta);
})->with([
    'administrador' => [CodigoPerfil::Admin, 302],
    'atendente' => [CodigoPerfil::Atendente, 302],
    'mecânico' => [CodigoPerfil::Mecanico, 403],
    'cliente' => [CodigoPerfil::Cliente, 403],
]);

it('não lança item em ordem encerrada', function () {
    entrarComo(CodigoPerfil::Admin);
    $servico = Servico::factory()->create();
    $this->ordem->update(['status' => StatusOs::Concluida]);

    $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $servico->id, 'quantidade' => 1])
        ->assertForbidden();

    expect($this->ordem->itens()->count())->toBe(0);
});

describe('quem executa o serviço', function () {
    it('sem escolha, o executor é o responsável da ordem', function () {
        entrarComo(CodigoPerfil::Atendente);
        $servico = Servico::factory()->create();

        $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", ['servico_id' => $servico->id, 'quantidade' => 1])
            ->assertSessionHasNoErrors();

        expect($this->ordem->itens()->sole()->mecanico_id)->toBe($this->ordem->mecanico_id);
    });

    it('aceita um mecânico de apoio como executor', function () {
        entrarComo(CodigoPerfil::Atendente);
        $apoio = usuarioCom(CodigoPerfil::Mecanico)->mecanico;
        $this->ordem->apoio()->attach($apoio->id);
        $servico = Servico::factory()->create();

        $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", [
            'servico_id' => $servico->id, 'quantidade' => 1, 'mecanico_id' => $apoio->id,
        ])->assertSessionHasNoErrors();

        expect($this->ordem->itens()->sole()->mecanico_id)->toBe($apoio->id);
    });

    it('recusa um executor que não é da equipe desta ordem', function () {
        entrarComo(CodigoPerfil::Atendente);
        $forasteiro = usuarioCom(CodigoPerfil::Mecanico)->mecanico;
        $servico = Servico::factory()->create();

        $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", [
            'servico_id' => $servico->id, 'quantidade' => 1, 'mecanico_id' => $forasteiro->id,
        ])->assertSessionHasErrors('mecanico_id');

        expect($this->ordem->itens()->count())->toBe(0);
    });

    it('peça não tem executor, mesmo que o formulário mande um', function () {
        entrarComo(CodigoPerfil::Atendente);
        $peca = Servico::factory()->peca(estoque: 5)->create();

        $this->post("/ordens/{$this->ordem->getRouteKey()}/itens", [
            'servico_id' => $peca->id, 'quantidade' => 1, 'mecanico_id' => $this->ordem->mecanico_id,
        ])->assertSessionHasNoErrors();

        expect($this->ordem->itens()->sole()->mecanico_id)->toBeNull();
    });

    it('o mesmo serviço por executores diferentes são linhas diferentes', function () {
        entrarComo(CodigoPerfil::Atendente);
        $apoio = usuarioCom(CodigoPerfil::Mecanico)->mecanico;
        $this->ordem->apoio()->attach($apoio->id);
        $servico = Servico::factory()->create();
        $url = "/ordens/{$this->ordem->getRouteKey()}/itens";

        $this->post($url, ['servico_id' => $servico->id, 'quantidade' => 1]);
        $this->post($url, ['servico_id' => $servico->id, 'quantidade' => 2]);
        $this->post($url, ['servico_id' => $servico->id, 'quantidade' => 1, 'mecanico_id' => $apoio->id]);

        expect($this->ordem->itens()->count())->toBe(2)
            ->and($this->ordem->itens()->where('mecanico_id', $this->ordem->mecanico_id)->sole()->quantidade)->toBe(3);
    });

    it('a coluna "Executado por" é da equipe: o cliente não a vê', function () {
        $servico = Servico::factory()->create(['nome' => 'Alinhamento']);
        $this->ordem->mecanico->user->update(['name' => 'Executor Exato']);
        $this->ordem->itens()->create([
            'servico_id' => $servico->id, 'quantidade' => 1, 'preco_unitario' => 50, 'mecanico_id' => $this->ordem->mecanico_id,
        ]);

        $this->actingAs(usuarioCom(CodigoPerfil::Atendente))->get("/ordens/{$this->ordem->getRouteKey()}")
            ->assertSee('Executado por')->assertSee('Executor Exato');

        $dono = usuarioCom(CodigoPerfil::Cliente);
        $this->ordem->update(['cliente_id' => $dono->cliente->id]);

        $this->actingAs($dono)->get("/ordens/{$this->ordem->getRouteKey()}")
            ->assertOk()->assertSee('Alinhamento')->assertDontSee('Executado por');
    });
});
