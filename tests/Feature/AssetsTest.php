<?php

// Erro real do projeto: os ícones sumiam quando o sistema ficava numa subpasta do XAMPP.
// No "php artisan serve" tudo funcionava, então só um olho atento (ou este teste) pegava.
it('não deixa o CSS pedir arquivos na raiz do site', function () {
    $arquivos = glob(public_path('build/assets/*.css'));

    $absolutos = [];

    foreach ($arquivos as $arquivo) {
        // url(/build/...) começa na raiz do site; url(./fonte.woff2) é relativo ao próprio CSS.
        if (preg_match_all('/url\(\s*["\']?\/(?!\/)[^)]*\)/', file_get_contents($arquivo), $achados)) {
            $absolutos[basename($arquivo)] = $achados[0];
        }
    }

    expect($absolutos)->toBe([]);
})->skip(fn () => glob(public_path('build/assets/*.css')) === [], 'Rode "npm run build" antes.');
