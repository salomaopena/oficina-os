<?php

use App\Relatorios\Csv;

it('protege contra fórmulas', function (string $texto) {
    expect(Csv::celula($texto))->toBe("'{$texto}");
})->with(['=1+1', '+55 11 99999-9999', '-2+3', '@SOMA(A1)', "\tcom tab"]);

it('deixa texto comum como está', function (string $texto) {
    expect(Csv::celula($texto))->toBe($texto);
})->with(['Fiat Uno', 'João da Silva', '1234,56', 'a=b']);
