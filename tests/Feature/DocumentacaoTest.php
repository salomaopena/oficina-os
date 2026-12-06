<?php

use Illuminate\Support\Facades\Artisan;

/*
| Documentação que mente é pior que nenhuma. Estes testes conferem
| que todo comando e todo link citado no README existe de verdade.
*/
it('todo comando oficina: citado no README existe', function () {
    preg_match_all('/oficina:[a-z-]+/', file_get_contents(base_path('README.md')), $achados);

    expect($achados[0])->not->toBeEmpty();

    foreach (array_unique($achados[0]) as $comando) {
        expect(array_key_exists($comando, Artisan::all()))->toBeTrue("o README cita {$comando}, que não existe");
    }
});

it('todo script do composer citado no README existe', function () {
    $scripts = array_keys(json_decode(file_get_contents(base_path('composer.json')), true)['scripts']);

    preg_match_all('/composer ([a-z-]+)/', file_get_contents(base_path('README.md')), $achados);

    foreach (array_unique($achados[1]) as $script) {
        expect($scripts)->toContain($script);
    }
});

it('todo link para arquivo do README aponta para um arquivo que existe', function () {
    preg_match_all('/\]\(((?!http)[^)#]+)\)/', file_get_contents(base_path('README.md')), $achados);

    foreach ($achados[1] as $caminho) {
        expect(file_exists(base_path($caminho)))->toBeTrue("link quebrado no README: {$caminho}");
    }
});
