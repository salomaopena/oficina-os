<?php

use App\Enums\CodigoPerfil;
use App\Models\Marca;

it('deixa a equipe ver a lista de marcas', function (CodigoPerfil $perfil) {
    entrarComo($perfil);
    Marca::create(['nome' => 'Fiat']);

    $this->get('/marcas')->assertOk()->assertSee('Fiat');
})->with([CodigoPerfil::Admin, CodigoPerfil::Atendente]);

it('não deixa mecânico nem cliente nem olhar', function (CodigoPerfil $perfil) {
    entrarComo($perfil);

    $this->get('/marcas')->assertForbidden();
    $this->post('/marcas', ['nome' => 'Fiat'])->assertForbidden();

    expect(Marca::count())->toBe(0);
})->with([CodigoPerfil::Mecanico, CodigoPerfil::Cliente]);

it('cadastra uma marca arrumando os espaços', function () {
    entrarComo(CodigoPerfil::Atendente);

    $this->post('/marcas', ['nome' => '  Fiat   Automóveis '])->assertRedirect(route('marcas.index'));

    expect(Marca::first()->nome)->toBe('Fiat Automóveis');
});

it('recusa nome inválido e devolve para a janela reabrir', function (mixed $nome) {
    entrarComo(CodigoPerfil::Atendente);

    $this->from('/marcas')
        ->post('/marcas', ['nome' => $nome, '_modal' => 'modal-marca', '_acao' => route('marcas.store')])
        ->assertRedirect('/marcas')
        ->assertSessionHasErrors('nome')
        ->assertSessionHasInput('_modal', 'modal-marca');

    expect(Marca::count())->toBe(0);
})->with([
    'vazio' => '',
    'uma letra' => 'x',
    'comprido demais' => str_repeat('a', 51),
    'lista em vez de texto' => [['a']],
]);

it('recusa marca repetida, mesmo escrita diferente nos espaços', function () {
    entrarComo(CodigoPerfil::Atendente);
    Marca::create(['nome' => 'Fiat']);

    $this->post('/marcas', ['nome' => ' Fiat '])->assertSessionHasErrors('nome');
});

it('edita sem acusar o próprio nome como repetido', function () {
    entrarComo(CodigoPerfil::Atendente);
    $marca = Marca::create(['nome' => 'Fiat']);

    $this->put("/marcas/{$marca->getRouteKey()}", ['nome' => 'Fiat'])->assertSessionHasNoErrors();
});

it('não exclui marca que tem modelos', function () {
    entrarComo(CodigoPerfil::Atendente);
    $marca = Marca::create(['nome' => 'Fiat']);
    $marca->modelos()->create(['nome' => 'Uno']);

    $this->delete("/marcas/{$marca->getRouteKey()}")->assertSessionHas('erro');

    expect(Marca::count())->toBe(1);
});
