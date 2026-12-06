<?php

use App\Enums\CodigoPerfil;

it('manda o visitante para o login quando ele pede uma tela do sistema', function () {
    $this->get('/ordens')->assertRedirect(route('login'));
});

it('deixa entrar com a senha certa', function () {
    $usuario = usuarioCom(CodigoPerfil::Atendente);

    $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($usuario);
});

it('recusa a senha errada sem dizer o que errou', function () {
    $usuario = usuarioCom(CodigoPerfil::Atendente);

    $this->from('/login')->post('/login', ['email' => $usuario->email, 'password' => 'errada'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
});

it('não deixa entrar quem foi desativado', function () {
    $usuario = usuarioCom(CodigoPerfil::Atendente);
    $usuario->update(['ativo' => false]);

    $this->post('/login', ['email' => $usuario->email, 'password' => 'password']);

    $this->assertGuest();
});

it('bloqueia depois de cinco erros seguidos', function () {
    $usuario = usuarioCom(CodigoPerfil::Atendente);

    foreach (range(1, 5) as $tentativa) {
        $this->post('/login', ['email' => $usuario->email, 'password' => 'errada']);
    }

    // Agora nem a senha certa entra.
    $this->post('/login', ['email' => $usuario->email, 'password' => 'password']);

    $this->assertGuest();
});

it('mostra o dashboard a quem entrou', function () {
    entrarComo(CodigoPerfil::Atendente);

    $this->get('/')->assertOk()->assertSee('Dashboard');
});
