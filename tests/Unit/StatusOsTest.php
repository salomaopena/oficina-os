<?php

use App\Enums\StatusOs;

it('lista para onde cada status pode ir', function (StatusOs $de, array $para) {
    expect($de->transicoes())->toBe($para);
})->with([
    'pendente' => [StatusOs::Pendente, [StatusOs::EmAndamento, StatusOs::Cancelada]],
    'em andamento' => [StatusOs::EmAndamento, [StatusOs::Concluida, StatusOs::Cancelada]],
    'concluída' => [StatusOs::Concluida, []],
    'cancelada' => [StatusOs::Cancelada, []],
]);

it('não deixa pular etapas', function () {
    expect(StatusOs::Pendente->podeMudarPara(StatusOs::Concluida))->toBeFalse()
        ->and(StatusOs::Pendente->podeMudarPara(StatusOs::EmAndamento))->toBeTrue();
});

it('não deixa voltar de um estado final', function (StatusOs $final, StatusOs $destino) {
    expect($final->podeMudarPara($destino))->toBeFalse();
})->with([StatusOs::Concluida, StatusOs::Cancelada])
    ->with(StatusOs::cases());

it('só considera abertas a pendente e a em andamento', function () {
    $abertas = array_filter(StatusOs::cases(), fn (StatusOs $s) => $s->estaAberta());

    expect($abertas)->toHaveCount(2);
});
