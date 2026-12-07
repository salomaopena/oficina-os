<?php

use App\Enums\CodigoPerfil;
use App\Enums\StatusOs;
use App\Exceptions\RegraDaOficina;
use App\Models\Cliente;
use App\Models\Modelo;
use App\Models\User;
use App\Models\Veiculo;
use App\Privacidade\DadosDoTitular;
use App\Privacidade\LivroDeEsquecidos;
use Illuminate\Support\Facades\File;

/** Um cliente (com carro e ordem concluída) pronto para ser esquecido. */
function clienteParaEsquecer(string $nome = 'Fulana de Tal', string $documento = '111.222.333-44'): Cliente
{
    $usuario = usuarioCom(CodigoPerfil::Cliente);
    $usuario->forceFill(['name' => $nome, 'email' => strtolower(str_replace(' ', '.', $nome)).'@exemplo.com', 'telefone' => '(11) 98765-4321'])->save();
    $usuario->cliente->update(['documento' => $documento]);
    Modelo_garantir();
    umaOrdem(['veiculo_id' => Veiculo::factory()->create(['cliente_id' => $usuario->cliente->id])->id, 'status' => StatusOs::Concluida, 'data_saida' => today()]);

    return $usuario->cliente->fresh();
}

function Modelo_garantir(): void
{
    Modelo::count() || Modelo::factory()->create();
}

/** Finge o que acontece quando se restaura uma cópia de ANTES do pedido: a pessoa volta como era. */
function trazerDeVolta(Cliente $cliente, string $nome, string $documento): void
{
    $cliente->user->forceFill([
        'name' => $nome, 'email' => strtolower(str_replace(' ', '.', $nome)).'@exemplo.com', 'telefone' => '(11) 98765-4321',
        'ativo' => true, 'anonimizado_em' => null,
    ])->save();
    $cliente->forceFill(['documento' => $documento])->save();
}

describe('o livro de esquecidos', function () {
    it('começa vazio, e sem arquivo', function () {
        expect(app(LivroDeEsquecidos::class)->clientes())->toBe([])->and(is_file($this->livro))->toBeFalse();
    });

    it('anota um cliente por linha e cria a pasta que faltar', function () {
        $livro = app(LivroDeEsquecidos::class);

        $livro->anotar(7);
        $livro->anotar(9);

        expect($livro->clientes())->toBe([7, 9])->and(file($this->livro, FILE_IGNORE_NEW_LINES))->toHaveCount(2);
    });

    it('o mesmo cliente anotado duas vezes conta uma vez', function () {
        $livro = app(LivroDeEsquecidos::class);

        $livro->anotar(7);
        $livro->anotar(7);

        expect($livro->clientes())->toBe([7]);
    });

    it('ignora linhas em branco e linhas sem número', function () {
        File::ensureDirectoryExists(dirname($this->livro));
        file_put_contents($this->livro, "\n{\"cliente_id\":3,\"em\":\"x\"}\n\n{\"outra\":1}\n");

        expect(app(LivroDeEsquecidos::class)->clientes())->toBe([3]);
    });

    it('guarda só o número e a data: nenhum dado pessoal', function () {
        $cliente = clienteParaEsquecer('Fulana de Tal');

        app(DadosDoTitular::class)->anonimizar($cliente);

        $conteudo = file_get_contents($this->livro);

        expect(array_keys(json_decode(trim($conteudo), true)))->toBe(['cliente_id', 'em'])
            ->and($conteudo)->not->toContain('Fulana')->not->toContain('111.222')->not->toContain('exemplo.com');
    });

    it('anonimizar escreve no livro, uma vez', function () {
        $cliente = clienteParaEsquecer();

        app(DadosDoTitular::class)->anonimizar($cliente);

        expect(app(LivroDeEsquecidos::class)->clientes())->toBe([$cliente->id]);
    });

    it('uma anonimização recusada não entra no livro', function () {
        $cliente = clienteParaEsquecer();
        umaOrdem(['veiculo_id' => $cliente->veiculos()->first()->id, 'status' => StatusOs::EmAndamento, 'data_saida' => null]);

        expect(fn () => app(DadosDoTitular::class)->anonimizar($cliente))->toThrow(RegraDaOficina::class);

        expect(app(LivroDeEsquecidos::class)->clientes())->toBe([]);
    });

    it('se o livro não puder ser escrito, a pessoa continua anonimizada e o erro vai para o relatório', function () {
        $cliente = clienteParaEsquecer();
        // O "arquivo" é uma pasta: escrever nele falha.
        File::ensureDirectoryExists($this->livro);
        config(['oficina.livro_de_esquecidos' => $this->livro]);

        app(DadosDoTitular::class)->anonimizar($cliente);

        expect($cliente->user->fresh()->anonimizado_em)->not->toBeNull();
    });

    it('o livro de verdade fica fora do banco, no storage', function () {
        expect(config('oficina.livro_de_esquecidos'))->toBe($this->livro)
            ->and((new ReflectionClass(LivroDeEsquecidos::class))->getMethod('arquivo')->invoke(app(LivroDeEsquecidos::class)))->toBe($this->livro);
    });
});

describe('oficina:reaplicar-esquecidos', function () {
    it('anonimiza de novo quem voltou numa cópia antiga', function () {
        $cliente = clienteParaEsquecer('Fulana de Tal', '111.222.333-44');
        app(DadosDoTitular::class)->anonimizar($cliente);
        trazerDeVolta($cliente, 'Fulana de Tal', '111.222.333-44');

        expect($cliente->user->fresh()->name)->toBe('Fulana de Tal');

        $this->artisan('oficina:reaplicar-esquecidos')->expectsOutputToContain('1 cliente(s) anonimizado(s) de novo.')->assertSuccessful();

        $usuario = $cliente->user->fresh();
        expect($usuario->name)->toBe('Cliente anonimizado')
            ->and($usuario->email)->toBe("anonimizado-{$usuario->id}@anonimizado.invalid")
            ->and($usuario->telefone)->toBeNull()
            ->and($usuario->ativo)->toBeFalse()
            ->and($usuario->anonimizado_em)->not->toBeNull()
            ->and($cliente->fresh()->documento)->toBeNull();
    });

    it('quem já está anonimizado é deixado em paz', function () {
        $cliente = clienteParaEsquecer();
        app(DadosDoTitular::class)->anonimizar($cliente);
        $quando = $cliente->user->fresh()->anonimizado_em;

        $this->travelTo(now()->addDay());
        $this->artisan('oficina:reaplicar-esquecidos')->expectsOutputToContain('0 cliente(s)')->assertSuccessful();

        expect($cliente->user->fresh()->anonimizado_em->equalTo($quando))->toBeTrue();
    });

    it('pode rodar duas vezes seguidas sem efeito', function () {
        $cliente = clienteParaEsquecer();
        app(DadosDoTitular::class)->anonimizar($cliente);
        trazerDeVolta($cliente, 'Fulana de Tal', '111.222.333-44');

        $this->artisan('oficina:reaplicar-esquecidos')->expectsOutputToContain('1 cliente(s)')->assertSuccessful();
        $this->artisan('oficina:reaplicar-esquecidos')->expectsOutputToContain('0 cliente(s)')->assertSuccessful();
    });

    it('um cliente que não existe nesta cópia é simplesmente pulado', function () {
        app(LivroDeEsquecidos::class)->anotar(987654);

        $this->artisan('oficina:reaplicar-esquecidos')->expectsOutputToContain('0 cliente(s)')->assertSuccessful();
    });

    it('sem livro, não há o que fazer', function () {
        $this->artisan('oficina:reaplicar-esquecidos')->expectsOutputToContain('0 cliente(s)')->assertSuccessful();
    });

    it('quando um não pode ser refeito, diz qual e motivo, falha, e refaz os outros', function () {
        $primeiro = clienteParaEsquecer('Primeira Pessoa', '100.000.000-01');
        $segundo = clienteParaEsquecer('Segunda Pessoa', '200.000.000-02');
        app(DadosDoTitular::class)->anonimizar($primeiro);
        app(DadosDoTitular::class)->anonimizar($segundo);
        trazerDeVolta($primeiro, 'Primeira Pessoa', '100.000.000-01');
        trazerDeVolta($segundo, 'Segunda Pessoa', '200.000.000-02');
        // Na cópia antiga, a primeira tinha uma ordem aberta: agora o sistema se recusa a anonimizá-la sozinho.
        umaOrdem(['veiculo_id' => $primeiro->veiculos()->first()->id, 'status' => StatusOs::EmAndamento, 'data_saida' => null]);

        $this->artisan('oficina:reaplicar-esquecidos')
            ->expectsOutputToContain('1 cliente(s) anonimizado(s) de novo.')
            ->expectsOutputToContain("Cliente {$primeiro->id} continua com os dados: Há ordem de serviço em aberto")
            ->assertFailed();

        expect($primeiro->user->fresh()->name)->toBe('Primeira Pessoa')
            ->and($segundo->user->fresh()->name)->toBe('Cliente anonimizado');
    });

    it('também alcança quem está na lixeira', function () {
        $cliente = clienteParaEsquecer();
        app(DadosDoTitular::class)->anonimizar($cliente);
        trazerDeVolta($cliente, 'Fulana de Tal', '111.222.333-44');
        $cliente->delete();

        $this->artisan('oficina:reaplicar-esquecidos')->expectsOutputToContain('1 cliente(s)')->assertSuccessful();

        expect(User::withTrashed()->find($cliente->user_id)->name)->toBe('Cliente anonimizado');
    });
});
