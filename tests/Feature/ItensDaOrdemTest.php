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

    $this->post("/ordens/{$this->ordem->id}/itens", ['servico_id' => $filtro->id, 'quantidade' => 3])
        ->assertSessionHasNoErrors();

    expect($filtro->fresh()->estoque)->toBe(7)
        ->and($this->ordem->fresh()->total)->toBe('135.00');
});

it('serviço não tem estoque para gastar', function () {
    entrarComo(CodigoPerfil::Atendente);
    $servico = Servico::factory()->create(['preco' => 80]);

    $this->post("/ordens/{$this->ordem->id}/itens", ['servico_id' => $servico->id, 'quantidade' => 2]);

    expect($servico->fresh()->estoque)->toBeNull()
        ->and($this->ordem->fresh()->total)->toBe('160.00');
});

it('recusa quando falta estoque e não mexe em nada', function () {
    entrarComo(CodigoPerfil::Atendente);
    $pastilha = Servico::factory()->peca(estoque: 2)->create();

    $this->post("/ordens/{$this->ordem->id}/itens", ['servico_id' => $pastilha->id, 'quantidade' => 3])
        ->assertSessionHas('erro');

    expect($pastilha->fresh()->estoque)->toBe(2)
        ->and($this->ordem->itens()->count())->toBe(0);
});

it('usa o preço do catálogo, mesmo que o formulário envie outro', function () {
    entrarComo(CodigoPerfil::Atendente);
    $servico = Servico::factory()->create(['preco' => 100]);

    $this->post("/ordens/{$this->ordem->id}/itens", [
        'servico_id' => $servico->id, 'quantidade' => 1, 'preco_unitario' => 1,
    ]);

    expect($this->ordem->itens()->sole()->preco_unitario)->toBe('100.00');
});

it('congela o preço: mudar o catálogo depois não muda a ordem', function () {
    entrarComo(CodigoPerfil::Atendente);
    $servico = Servico::factory()->create(['preco' => 100]);
    $this->post("/ordens/{$this->ordem->id}/itens", ['servico_id' => $servico->id, 'quantidade' => 1]);

    $servico->update(['preco' => 999]);

    expect($this->ordem->fresh()->total)->toBe('100.00');
});

it('soma a quantidade quando o mesmo item é lançado de novo', function () {
    entrarComo(CodigoPerfil::Atendente);
    $servico = Servico::factory()->create();

    $this->post("/ordens/{$this->ordem->id}/itens", ['servico_id' => $servico->id, 'quantidade' => 1]);
    $this->post("/ordens/{$this->ordem->id}/itens", ['servico_id' => $servico->id, 'quantidade' => 2]);

    expect($this->ordem->itens()->sole()->quantidade)->toBe(3);
});

it('devolve a peça ao estoque quando o item é removido', function () {
    entrarComo(CodigoPerfil::Atendente);
    $peca = Servico::factory()->peca(estoque: 10)->create();
    $this->post("/ordens/{$this->ordem->id}/itens", ['servico_id' => $peca->id, 'quantidade' => 4]);
    $item = $this->ordem->itens()->sole();

    $this->delete("/ordens/{$this->ordem->id}/itens/{$item->id}");

    expect($peca->fresh()->estoque)->toBe(10)
        ->and($this->ordem->fresh()->total)->toBe('0.00');
});

it('não apaga o item de OUTRA ordem trocando o número no endereço', function () {
    entrarComo(CodigoPerfil::Atendente);
    $servico = Servico::factory()->create();
    $outra = umaOrdem();
    $outra->itens()->create(['servico_id' => $servico->id, 'quantidade' => 1, 'preco_unitario' => 100]);
    $itemDaOutra = $outra->itens()->sole();

    $this->delete("/ordens/{$this->ordem->id}/itens/{$itemDaOutra->id}")->assertNotFound();

    expect($outra->itens()->count())->toBe(1);
});

it('valida a quantidade', function (mixed $quantidade) {
    entrarComo(CodigoPerfil::Atendente);
    $servico = Servico::factory()->create();

    $this->post("/ordens/{$this->ordem->id}/itens", ['servico_id' => $servico->id, 'quantidade' => $quantidade])
        ->assertSessionHasErrors('quantidade');
})->with(['zero' => 0, 'negativa' => -1, 'texto' => 'abc', 'vazia' => '']);

it('quem pode mexer nos itens', function (CodigoPerfil $perfil, int $resposta) {
    entrarComo($perfil);
    $servico = Servico::factory()->create();

    $this->post("/ordens/{$this->ordem->id}/itens", ['servico_id' => $servico->id, 'quantidade' => 1])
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

    $this->post("/ordens/{$this->ordem->id}/itens", ['servico_id' => $servico->id, 'quantidade' => 1])
        ->assertForbidden();

    expect($this->ordem->itens()->count())->toBe(0);
});
