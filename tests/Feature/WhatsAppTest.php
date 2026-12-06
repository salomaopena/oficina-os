<?php

use App\Enums\CodigoPerfil;
use App\Models\User;
use App\Notifications\Canais\WhatsAppChannel;
use App\Notifications\OrcamentoParaAprovar;
use App\Notifications\OrdemConcluida;
use App\Ordens\Orcamentos;
use App\Support\Telefone;
use App\WhatsApp\Enviador;
use App\WhatsApp\HttpEnviador;
use App\WhatsApp\LogEnviador;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/** Um cliente que aceitou (ou não) os avisos, com o telefone dado. */
function clienteCom(?string $telefone, bool $aceitou): User
{
    $cliente = usuarioCom(CodigoPerfil::Cliente);
    $cliente->forceFill(['telefone' => $telefone, 'aviso_whatsapp_em' => $aceitou ? now() : null])->save();

    return $cliente->fresh();
}

describe('o telefone vira número de WhatsApp', function () {
    it('entende os jeitos de digitar', function (?string $digitado, ?string $esperado) {
        expect(Telefone::paraWhatsApp($digitado))->toBe($esperado);
    })->with([
        'com máscara' => ['(11) 98765-4321', '5511987654321'],
        'só dígitos' => ['11987654321', '5511987654321'],
        'com +55' => ['+55 11 98765-4321', '5511987654321'],
        'com 0055' => ['0055 11 98765-4321', '5511987654321'],
        'com zero na frente do DDD' => ['011 98765-4321', '5511987654321'],
        'celular antigo, sem o 9' => ['(11) 8765-4321', '5511987654321'],
        'fixo não recebe WhatsApp' => ['(11) 3456-7890', null],
        'fixo com dígito a mais não vira celular' => ['(11) 23456-7890', null],
        'curto demais' => ['98765-4321', null],
        'DDD que não existe' => ['(10) 98765-4321', null],
        'vazio' => ['', null],
        'nulo' => [null, null],
        'letras' => ['não tenho', null],
    ]);

    it('mostra bonito na tela e mascara para o log', function () {
        expect(Telefone::formatar('5511987654321'))->toBe('(11) 98765-4321')
            ->and(Telefone::mascarar('5511987654321'))->toBe('5511*****4321');
    });
});

describe('quem recebe', function () {
    it('só recebe no WhatsApp quem aceitou e tem celular válido', function (?string $telefone, bool $aceitou, bool $recebe) {
        $cliente = clienteCom($telefone, $aceitou);

        expect($cliente->numeroWhatsApp() !== null)->toBe($recebe);
    })->with([
        'aceitou e tem celular' => ['(11) 98765-4321', true, true],
        'não aceitou' => ['(11) 98765-4321', false, false],
        'aceitou mas o telefone é fixo' => ['(11) 3456-7890', true, false],
        'aceitou mas sem telefone' => [null, true, false],
    ]);

    it('o e-mail sai sempre; o WhatsApp só junto do consentimento', function () {
        $ordem = umaOrdem();

        $sim = clienteCom('(11) 98765-4321', true);
        $nao = clienteCom('(11) 98765-4321', false);

        expect((new OrdemConcluida($ordem))->via($sim))->toBe(['mail', WhatsAppChannel::class])
            ->and((new OrdemConcluida($ordem))->via($nao))->toBe(['mail']);
    });

    it('trocar o telefone desfaz o consentimento: o "sim" era para o número antigo', function () {
        $cliente = clienteCom('(11) 98765-4321', true);

        $cliente->update(['telefone' => '(21) 99999-0000']);

        expect($cliente->fresh()->aviso_whatsapp_em)->toBeNull();
    });

    it('salvar outros dados não mexe no consentimento', function () {
        $cliente = clienteCom('(11) 98765-4321', true);
        $quando = $cliente->aviso_whatsapp_em;

        $cliente->update(['endereco' => 'Rua Nova, 1']);

        expect($cliente->fresh()->aviso_whatsapp_em->equalTo($quando))->toBeTrue();
    });
});

describe('o canal', function () {
    it('envia a mensagem da notificação para o número', function () {
        $enviador = Mockery::mock(Enviador::class);
        $enviador->shouldReceive('enviar')->once()->with('5511987654321', Mockery::on(fn ($m) => str_contains($m, 'pronto') && str_contains($m, 'Olá, Ana!')));

        $cliente = clienteCom('(11) 98765-4321', true);
        $cliente->forceFill(['name' => 'Dr. Ana Souza'])->save();

        (new WhatsAppChannel($enviador))->send($cliente->fresh(), new OrdemConcluida(umaOrdem()));
    });

    it('não envia nada a quem desligou enquanto a mensagem esperava na fila', function () {
        $enviador = Mockery::mock(Enviador::class);
        $enviador->shouldNotReceive('enviar');

        // Sem o consentimento nem se tenta enviar: se tentasse, o erro seria registrado.
        $registrado = [];
        $this->app->make(ExceptionHandler::class)
            ->reportable(function (Throwable $e) use (&$registrado) {
                $registrado[] = $e::class;

                return false;
            });

        (new WhatsAppChannel($enviador))->send(clienteCom('(11) 98765-4321', false), new OrdemConcluida(umaOrdem()));

        expect($registrado)->toBe([]);
    });

    it('se o WhatsApp cair, nada quebra: o erro é registrado e a fila segue', function () {
        $enviador = Mockery::mock(Enviador::class);
        $enviador->shouldReceive('enviar')->andThrow(new RuntimeException('provedor fora do ar'));

        $registrado = [];
        $this->app->make(ExceptionHandler::class)
            ->reportable(function (RuntimeException $e) use (&$registrado) {
                $registrado[] = $e->getMessage();

                return false;
            });

        (new WhatsAppChannel($enviador))->send(clienteCom('(11) 98765-4321', true), new OrdemConcluida(umaOrdem()));

        expect($registrado)->toBe(['provedor fora do ar']);
    });

    it('o e-mail chega mesmo com o provedor de WhatsApp fora do ar', function () {
        config(['oficina.whatsapp.driver' => 'http', 'oficina.whatsapp.url' => 'https://zap.test/enviar']);
        Http::fake(['zap.test/*' => Http::response('erro', 500)]);

        $cliente = clienteCom('(11) 98765-4321', true);
        $cliente->notify(new OrdemConcluida(umaOrdem()));

        expect(true)->toBeTrue(); // não lançou: a notificação rodou inteira (fila "sync" nos testes)
        Http::assertSent(fn ($r) => $r->url() === 'https://zap.test/enviar');
    });

    it('a mensagem de orçamento leva o link assinado e o primeiro nome', function () {
        Notification::fake();
        $ordem = ordemParaOrcar();
        $cliente = $ordem->cliente->user;
        $cliente->forceFill(['name' => 'Dr. Ana Souza'])->save();

        $orcamento = app(Orcamentos::class)->enviar($ordem, auth()->user() ?? usuarioCom(CodigoPerfil::Atendente));
        $texto = (new OrcamentoParaAprovar($orcamento))->toWhatsApp($cliente->fresh());

        expect($texto)->toContain('Olá, Ana!')->toContain($orcamento->link())->toContain('250,00');
    });
});

describe('os enviadores', function () {
    it('"log" não envia nada: escreve no log, com o número mascarado', function () {
        Log::spy();

        (new LogEnviador)->enviar('5511987654321', 'oi');

        Log::shouldHaveReceived('info')->withArgs(fn ($m) => str_contains($m, '5511*****4321') && ! str_contains($m, '987654321'))->once();
    });

    it('"http" faz um POST com o token, o número e a mensagem', function () {
        Http::fake(['zap.test/*' => Http::response(['ok' => true])]);

        (new HttpEnviador('https://zap.test/enviar', 'segredo'))->enviar('5511987654321', 'oi');

        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && $r->hasHeader('Authorization', 'Bearer segredo')
            && $r['to'] === '5511987654321'
            && $r['message'] === 'oi');
    });

    it('"http" sem endereço configurado avisa em vez de falhar em silêncio', function () {
        expect(fn () => (new HttpEnviador('', 'x'))->enviar('5511987654321', 'oi'))->toThrow(RuntimeException::class, 'OFICINA_WHATSAPP_URL');
    });

    it('o driver do .env decide quem envia', function () {
        config(['oficina.whatsapp.driver' => 'log']);
        expect(app(Enviador::class))->toBeInstanceOf(LogEnviador::class);

        config(['oficina.whatsapp.driver' => 'http', 'oficina.whatsapp.url' => 'https://zap.test']);
        expect(app(Enviador::class))->toBeInstanceOf(HttpEnviador::class);
    });
});

describe('o aceite em Meu perfil', function () {
    function salvarPerfil(User $usuario, array $extra = [])
    {
        return test()->actingAs($usuario)->put('/meu-perfil', [
            'name' => $usuario->name,
            'telefone' => $usuario->telefone,
            ...$extra,
        ]);
    }

    it('marcar a caixa grava o aceite com a data', function () {
        $cliente = clienteCom('(11) 98765-4321', false);

        salvarPerfil($cliente, ['aviso_whatsapp' => '1'])->assertSessionHas('sucesso');

        expect($cliente->fresh()->aviso_whatsapp_em)->not->toBeNull();
    });

    it('desmarcar a caixa tira o aceite', function () {
        $cliente = clienteCom('(11) 98765-4321', true);

        salvarPerfil($cliente)->assertSessionHas('sucesso');

        expect($cliente->fresh()->aviso_whatsapp_em)->toBeNull();
    });

    it('aceitar sem celular válido é recusado e nada é gravado', function () {
        $cliente = clienteCom('(11) 3456-7890', false);

        salvarPerfil($cliente, ['aviso_whatsapp' => '1'])->assertSessionHasErrors('telefone');

        expect($cliente->fresh()->aviso_whatsapp_em)->toBeNull();
    });

    it('continuar aceitando mantém a data original', function () {
        $cliente = clienteCom('(11) 98765-4321', false);
        $cliente->forceFill(['aviso_whatsapp_em' => now()->subMonths(3)->startOfSecond()])->save();
        $antes = $cliente->fresh()->aviso_whatsapp_em;

        salvarPerfil($cliente->fresh(), ['aviso_whatsapp' => '1', 'endereco' => 'Rua Nova, 1']);

        expect($cliente->fresh()->aviso_whatsapp_em->equalTo($antes))->toBeTrue();
    });

    it('trocar o telefone e continuar com a caixa marcada renova o aceite para o número novo', function () {
        $cliente = clienteCom('(11) 98765-4321', false);
        $cliente->forceFill(['aviso_whatsapp_em' => now()->subMonths(3)])->save();

        salvarPerfil($cliente->fresh(), ['telefone' => '(21) 99999-0000', 'aviso_whatsapp' => '1']);

        expect($cliente->fresh()->aviso_whatsapp_em->isToday())->toBeTrue();
    });

    it('trocar o telefone com a caixa desmarcada deixa sem aceite', function () {
        $cliente = clienteCom('(11) 98765-4321', true);

        salvarPerfil($cliente, ['telefone' => '(21) 99999-0000']);

        expect($cliente->fresh()->aviso_whatsapp_em)->toBeNull();
    });

    it('o aceite não entra por atribuição em massa: ninguém aceita pelo outro', function () {
        $cliente = clienteCom('(11) 98765-4321', false);

        $cliente->update(['aviso_whatsapp_em' => now()]);

        expect($cliente->fresh()->aviso_whatsapp_em)->toBeNull();
    });

    it('a tela mostra a caixa marcada e desde quando', function () {
        $cliente = clienteCom('(11) 98765-4321', true);

        $this->actingAs($cliente)->get('/meu-perfil')
            ->assertOk()
            ->assertSee('Quero receber avisos no WhatsApp')
            ->assertSee('checked', false)
            ->assertSeeText('Aceito em '.now()->format('d/m/Y'));
    });
});
