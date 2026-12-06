<?php

use App\Enums\CodigoPerfil;
use App\Enums\StatusOs;
use App\Models\Modelo;
use App\Models\Servico;
use App\Relatorios\RelatorioDoPeriodo;

beforeEach(fn () => Modelo::factory()->create());

it('só o administrador abre os relatórios e baixa o CSV', function (CodigoPerfil $perfil, int $resposta) {
    entrarComo($perfil);

    $this->get('/relatorios')->assertStatus($resposta);
    $this->get('/relatorios/exportar')->assertStatus($resposta);
})->with([
    'administrador' => [CodigoPerfil::Admin, 200],
    'atendente' => [CodigoPerfil::Atendente, 403],
    'mecânico' => [CodigoPerfil::Mecanico, 403],
    'cliente' => [CodigoPerfil::Cliente, 403],
]);

it('não quebra num período sem nada concluído', function () {
    entrarComo(CodigoPerfil::Admin);

    $this->get('/relatorios?de=2020-01-01&ate=2020-01-31')->assertOk()->assertSee('Nada concluído no período.');
});

it('recusa um período invertido', function () {
    entrarComo(CodigoPerfil::Admin);

    $this->get('/relatorios?de=2026-02-01&ate=2026-01-01')->assertSessionHasErrors('ate');
});

it('soma só o que foi concluído dentro do período', function () {
    entrarComo(CodigoPerfil::Admin);
    $servico = Servico::factory()->create(['preco' => 200]);

    $dentro = umaOrdem(['status' => StatusOs::Concluida, 'data_saida' => today()]);
    $dentro->itens()->create(['servico_id' => $servico->id, 'quantidade' => 1, 'preco_unitario' => 200]);

    $cancelada = umaOrdem(['status' => StatusOs::Cancelada, 'data_saida' => today()]);
    $cancelada->itens()->create(['servico_id' => $servico->id, 'quantidade' => 5, 'preco_unitario' => 200]);

    $this->get('/relatorios')->assertOk()->assertSee('200,00')->assertDontSee('1.200,00');
});

it('exporta o CSV com BOM, ponto e vírgula e proteção contra fórmula', function () {
    entrarComo(CodigoPerfil::Admin);
    $ordem = umaOrdem(['status' => StatusOs::Concluida, 'data_saida' => today()]);
    $ordem->cliente->user->update(['name' => '=1+1']);
    $ordem->itens()->create([
        'servico_id' => Servico::factory()->create()->id, 'quantidade' => 1, 'preco_unitario' => 100,
    ]);

    $csv = $this->get('/relatorios/exportar')->assertOk()->streamedContent();

    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->and($csv)->toContain('OS;Saída;Cliente')
        ->and($csv)->toContain("'=1+1")
        ->and($csv)->not->toContain(';=1+1;');
});

it('conta a ordem para o responsável e para o apoio, e o CSV lista a equipe', function () {
    entrarComo(CodigoPerfil::Admin);
    $apoio = usuarioCom(CodigoPerfil::Mecanico);
    $apoio->update(['name' => 'Funileiro Fabio']);

    $ordem = umaOrdem(['status' => StatusOs::Concluida, 'data_saida' => today()]);
    $ordem->mecanico->user->update(['name' => 'Chefe Carlos']);
    $ordem->apoio()->attach($apoio->mecanico->id);
    $ordem->itens()->create([
        'servico_id' => Servico::factory()->create()->id, 'quantidade' => 1, 'preco_unitario' => 300,
    ]);

    // Uma ordem concluída em que o Fabio NÃO trabalhou, e uma cancelada em que trabalhou.
    umaOrdem(['status' => StatusOs::Concluida, 'data_saida' => today()]);
    $cancelada = umaOrdem(['status' => StatusOs::Cancelada, 'data_saida' => today()]);
    $cancelada->apoio()->attach($apoio->mecanico->id);

    $linhas = (new RelatorioDoPeriodo(today(), today()))->porMecanico()->keyBy('nome');

    expect($linhas['Chefe Carlos'])->toMatchArray(['quantidade' => 1, 'total' => 300.0])
        ->and($linhas['Funileiro Fabio'])->toMatchArray(['quantidade' => 1, 'total' => 300.0]);

    $csv = $this->get('/relatorios/exportar')->assertOk()->streamedContent();

    expect($csv)->toContain('"Chefe Carlos";"Funileiro Fabio"');
});
