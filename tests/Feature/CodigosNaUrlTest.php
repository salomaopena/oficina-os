<?php

use App\Enums\CodigoPerfil;
use App\Models\Cliente;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\Veiculo;
use App\Support\Codigo;

beforeEach(fn () => Modelo::factory()->create());

describe('o código', function () {
    it('volta ao número original e é sempre o mesmo para o mesmo registro', function () {
        $codigo = Codigo::cifrar(24, Cliente::class);

        expect(Codigo::decifrar($codigo, Cliente::class))->toBe(24)
            ->and(Codigo::cifrar(24, Cliente::class))->toBe($codigo)
            ->and($codigo)->toHaveLength(22)
            ->and($codigo)->toMatch('/^[A-Za-z0-9_-]+$/');
    });

    it('números vizinhos não geram códigos parecidos', function () {
        $a = Codigo::cifrar(24, Cliente::class);
        $b = Codigo::cifrar(25, Cliente::class);

        expect($a)->not->toBe($b)
            ->and(similar_text($a, $b))->toBeLessThan(10);
    });

    it('o código de um tipo não vale para outro', function () {
        $codigo = Codigo::cifrar(7, Cliente::class);

        expect(Codigo::decifrar($codigo, Veiculo::class))->toBeNull();
    });

    it('recusa número puro, lixo e código adulterado', function (mixed $entrada) {
        expect(Codigo::decifrar($entrada, Cliente::class))->toBeNull();
    })->with([
        'o próprio número' => '24',
        'vazio' => '',
        'curto' => 'abc',
        'longo demais' => str_repeat('a', 40),
        'caracteres de fora' => str_repeat('!', 22),
        'não é texto' => 24,
        'nulo' => null,
    ]);

    it('mudar uma letra invalida o código', function () {
        $codigo = Codigo::cifrar(24, Cliente::class);
        $adulterado = ($codigo[0] === 'A' ? 'B' : 'A').substr($codigo, 1);

        expect(Codigo::decifrar($adulterado, Cliente::class))->toBeNull();
    });

    it('cada registro tem um único código: as variações do último caractere não abrem nada', function () {
        $codigo = Codigo::cifrar(42, Cliente::class);
        $inicio = substr($codigo, 0, -1);
        $alfabeto = str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_');

        $abrem = array_filter($alfabeto, fn (string $letra) => Codigo::decifrar($inicio.$letra, Cliente::class) === 42);

        expect(array_values($abrem))->toBe([substr($codigo, -1)]);
    });

    it('sem APP_KEY, recusa funcionar em vez de usar uma chave que todo mundo conhece', function () {
        config(['app.key' => '']);

        expect(fn () => Codigo::cifrar(1, Cliente::class))->toThrow(RuntimeException::class, 'APP_KEY vazio');
    });

    it('trocar a chave do sistema invalida os códigos', function () {
        $codigo = Codigo::cifrar(24, Cliente::class);

        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        expect(Codigo::decifrar($codigo, Cliente::class))->toBeNull();
    });
});

describe('os endereços', function () {
    it('nunca mostram o número do registro', function () {
        $admin = entrarComo(CodigoPerfil::Admin);
        $ordem = umaOrdem(['id' => 4321]);

        $this->get("/ordens/{$ordem->getRouteKey()}")->assertOk();

        expect(route('ordens.show', $ordem))->not->toContain('4321')
            ->and(route('veiculos.show', $ordem->veiculo))->not->toEndWith('/'.$ordem->veiculo_id)
            ->and(route('clientes.edit', $ordem->cliente))->not->toEndWith('/'.$ordem->cliente_id.'/edit');
    });

    it('o endereço antigo, com o número, dá 404', function (string $modelo, string $rota) {
        entrarComo(CodigoPerfil::Admin);
        $registro = match ($modelo) {
            'ordem' => umaOrdem(),
            'cliente' => umaOrdem()->cliente,
            'veiculo' => umaOrdem()->veiculo,
            'mecanico' => usuarioCom(CodigoPerfil::Mecanico)->mecanico,
        };

        $this->get(str_replace('{id}', (string) $registro->getKey(), $rota))->assertNotFound();
        $this->get(str_replace('{id}', $registro->getRouteKey(), $rota))->assertOk();
    })->with([
        'ordem' => ['ordem', '/ordens/{id}'],
        'cliente' => ['cliente', '/clientes/{id}'],
        'veículo' => ['veiculo', '/veiculos/{id}'],
        'mecânico' => ['mecanico', '/mecanicos/{id}/edit'],
    ]);

    it('o código de um cliente não abre um veículo', function () {
        entrarComo(CodigoPerfil::Admin);
        $ordem = umaOrdem();

        $this->get("/veiculos/{$ordem->cliente->getRouteKey()}")->assertNotFound();
    });

    it('um código certo não dispensa a permissão', function () {
        $dono = entrarComo(CodigoPerfil::Cliente);
        $deOutro = umaOrdem();

        $this->get("/ordens/{$deOutro->getRouteKey()}")->assertForbidden();
    });

    it('as páginas só trazem links com código', function () {
        entrarComo(CodigoPerfil::Admin);
        $ordem = umaOrdem(['id' => 9876]);

        $html = $this->get('/ordens')->assertOk()->getContent();

        expect($html)->toContain("/ordens/{$ordem->getRouteKey()}")
            ->not->toContain('/ordens/9876');
    });
});

describe('os filtros do endereço', function () {
    it('filtram pelo código do mecânico, e o número puro não filtra', function () {
        entrarComo(CodigoPerfil::Admin);
        $ana = usuarioCom(CodigoPerfil::Mecanico)->mecanico;
        $daAna = umaOrdem(['mecanico_id' => $ana->id]);
        $deOutro = umaOrdem();

        $this->get('/ordens?mecanico_id='.$ana->getRouteKey())
            ->assertOk()->assertSee("/ordens/{$daAna->getRouteKey()}")->assertDontSee("/ordens/{$deOutro->getRouteKey()}");

        // O número, no lugar do código, é ignorado: a lista aparece inteira.
        $this->get('/ordens?mecanico_id='.$ana->id)
            ->assertOk()->assertSee("/ordens/{$deOutro->getRouteKey()}");
    });

    it('o filtro de modelos usa os códigos da marca e do modelo', function () {
        entrarComo(CodigoPerfil::Admin);
        $uno = Modelo::factory()->create(['nome' => 'Uno Mille']);
        $outro = Modelo::factory()->create(['nome' => 'Civic Touring']);

        $this->get('/modelos?marca_id='.$uno->marca->getRouteKey())
            ->assertOk()->assertSee('Uno Mille')->assertDontSee('Civic Touring');
    });

    it('os links "abrir ordem" e "novo veículo" levam o código', function () {
        entrarComo(CodigoPerfil::Admin);
        $veiculo = umaOrdem()->veiculo;

        $this->get("/veiculos/{$veiculo->getRouteKey()}")
            ->assertSee('veiculo_id='.$veiculo->getRouteKey(), false);
        $this->get('/ordens/nova?veiculo_id='.$veiculo->getRouteKey())->assertOk()->assertSee($veiculo->placa);
    });
});

describe('as respostas JSON', function () {
    it('trazem o código ao lado do número', function () {
        entrarComo(CodigoPerfil::Admin);
        $cliente = umaOrdem()->cliente;
        $marca = Marca::first();

        $this->getJson('/clientes/buscar?termo='.urlencode($cliente->user->name))
            ->assertOk()->assertJsonFragment(['id' => $cliente->id, 'codigo' => $cliente->getRouteKey()]);

        $this->getJson("/marcas/{$marca->getRouteKey()}/modelos")
            ->assertOk()->assertJsonStructure([['id', 'codigo', 'nome']]);

        $this->getJson("/clientes/{$cliente->getRouteKey()}/veiculos")
            ->assertOk()->assertJsonStructure([['id', 'codigo', 'nome']]);
    });
});

describe('a lixeira', function () {
    it('restaura pelo código do item', function () {
        entrarComo(CodigoPerfil::Admin);
        $marca = Marca::factory()->create();
        $marca->delete();

        $this->patch("/lixeira/marcas/{$marca->id}")->assertNotFound();
        $this->patch("/lixeira/marcas/{$marca->getRouteKey()}")->assertSessionHas('sucesso');

        expect($marca->fresh()->trashed())->toBeFalse();
    });
});
