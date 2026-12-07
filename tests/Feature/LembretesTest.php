<?php

use App\Agenda\Agenda;
use App\Agenda\Lembretes;
use App\Enums\CodigoPerfil;
use App\Enums\StatusDoAgendamento;
use App\Enums\StatusOs;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\Modelo;
use App\Models\User;
use App\Models\Veiculo;
use App\Notifications\Canais\WhatsAppChannel;
use App\Notifications\LembreteDeHorario;
use App\Notifications\LembreteDeRevisao;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

// Hoje, nos testes, é segunda-feira, 8h: a hora em que o comando roda.
beforeEach(function () {
    $this->travelTo('2026-12-07 08:00:00');
    Notification::fake();
    Modelo::count() || Modelo::factory()->create();
});

/** Um cliente (com conta) e um carro. */
function carroDeCliente(bool $aceitaRevisao = false): Veiculo
{
    $cliente = Cliente::factory()->create();

    if ($aceitaRevisao) {
        $cliente->user->forceFill(['lembretes_revisao_em' => now()])->save();
    }

    return Veiculo::factory()->create(['cliente_id' => $cliente->id])->fresh();
}

function marcadoPara(Veiculo $carro, string $quando): Agendamento
{
    return app(Agenda::class)->marcar($carro->cliente, $carro, CarbonImmutable::parse($quando), 'Revisão', User::factory()->create());
}

/** Uma ordem concluída, com a saída na data pedida. */
function visitaConcluidaEm(Veiculo $carro, string $saida, StatusOs $status = StatusOs::Concluida): void
{
    umaOrdem(['cliente_id' => $carro->cliente_id, 'veiculo_id' => $carro->id, 'status' => $status, 'data_saida' => $status === StatusOs::Concluida ? $saida : null]);
}

describe('lembrete do horário marcado', function () {
    it('avisa quem tem horário hoje mais tarde ou amanhã, uma vez só', function () {
        $hoje = carroDeCliente();
        $amanha = carroDeCliente();
        marcadoPara($hoje, '2026-12-07 17:00');
        marcadoPara($amanha, '2026-12-08 09:00');

        expect(app(Lembretes::class)->dosHorarios())->toBe(2);

        Notification::assertSentTo($hoje->cliente->user, LembreteDeHorario::class);
        Notification::assertSentTo($amanha->cliente->user, LembreteDeHorario::class);

        // O comando roda de novo (cron atrasado, alguém à mão): ninguém recebe duas vezes.
        expect(app(Lembretes::class)->dosHorarios())->toBe(0);
        Notification::assertCount(2);
    });

    it('não avisa o que ainda está longe, nem o que já passou', function () {
        $longe = carroDeCliente();
        $passou = carroDeCliente();
        marcadoPara($longe, '2026-12-09 09:00');
        // Um horário que já começou (8h05 de hoje, marcado pelo serviço antes e depois "viajamos" no tempo).
        $this->travelTo('2026-12-04 08:00:00');
        marcadoPara($passou, '2026-12-07 08:30');
        $this->travelTo('2026-12-07 09:00:00');

        expect(app(Lembretes::class)->dosHorarios())->toBe(0);
        Notification::assertNothingSent();
    });

    it('quem cancelou, faltou ou já compareceu não recebe', function (StatusDoAgendamento $status) {
        $carro = carroDeCliente();
        marcadoPara($carro, '2026-12-08 09:00')->forceFill(['status' => $status])->save();

        expect(app(Lembretes::class)->dosHorarios())->toBe(0);
    })->with([StatusDoAgendamento::Cancelado, StatusDoAgendamento::Faltou, StatusDoAgendamento::Compareceu]);

    it('conta desativada ou cliente excluído não recebe, e nada é marcado como enviado', function () {
        $inativo = carroDeCliente();
        $excluido = carroDeCliente();
        $a = marcadoPara($inativo, '2026-12-08 09:00');
        $b = marcadoPara($excluido, '2026-12-08 09:30');
        $inativo->cliente->user->forceFill(['ativo' => false])->save();
        $excluido->cliente->delete();

        expect(app(Lembretes::class)->dosHorarios())->toBe(0)
            ->and($a->fresh()->lembrete_enviado_em)->toBeNull()
            ->and($b->fresh()->lembrete_enviado_em)->toBeNull();
    });

    it('simular só conta: não envia e não marca', function () {
        $carro = carroDeCliente();
        $ag = marcadoPara($carro, '2026-12-08 09:00');

        expect(app(Lembretes::class)->dosHorarios(simular: true))->toBe(1)
            ->and($ag->fresh()->lembrete_enviado_em)->toBeNull();

        Notification::assertNothingSent();
        expect(app(Lembretes::class)->dosHorarios())->toBe(1);
    });

    it('se outra execução enviou entre a leitura e o envio, esta não envia de novo', function () {
        $carro = carroDeCliente();
        marcadoPara($carro, '2026-12-08 09:00');
        $feito = false;

        // Logo depois que a lista é lida, "outro processo" reivindica o lembrete.
        DB::listen(function ($consulta) use (&$feito) {
            if (! $feito && str_starts_with($consulta->sql, 'select') && str_contains($consulta->sql, 'from "agendamentos"')) {
                $feito = true;
                DB::table('agendamentos')->update(['lembrete_enviado_em' => now()]);
            }
        });

        expect(app(Lembretes::class)->dosHorarios())->toBe(0);
        Notification::assertNothingSent();
    });

    it('a mensagem traz a data por extenso, o carro e o primeiro nome', function () {
        $carro = carroDeCliente();
        $carro->cliente->user->forceFill(['name' => 'Dr. Ana Souza'])->save();
        $ag = marcadoPara($carro->fresh(), '2026-12-08 09:00');
        $usuario = $carro->cliente->user->fresh();

        $mail = (new LembreteDeHorario($ag))->toMail($usuario);
        $zap = (new LembreteDeHorario($ag))->toWhatsApp($usuario);

        expect($mail->greeting)->toBe('Olá, Ana!')
            ->and($zap)->toContain('Olá, Ana!')->toContain('terça-feira, 08/12 às 09:00')->toContain($carro->placa);
    });

    it('o WhatsApp vai junto só para quem aceitou', function () {
        $carro = carroDeCliente();
        $ag = marcadoPara($carro, '2026-12-08 09:00');
        $usuario = $carro->cliente->user;
        $usuario->forceFill(['telefone' => '(11) 98765-4321', 'aviso_whatsapp_em' => null])->save();

        expect((new LembreteDeHorario($ag))->via($usuario->fresh()))->toBe(['mail']);

        $usuario->forceFill(['aviso_whatsapp_em' => now()])->save();

        expect((new LembreteDeHorario($ag))->via($usuario->fresh()))->toBe(['mail', WhatsAppChannel::class]);
    });
});

describe('lembrete de revisão', function () {
    it('avisa quem aceitou e não volta há mais de seis meses', function () {
        $carro = carroDeCliente(aceitaRevisao: true);
        visitaConcluidaEm($carro, '2026-05-01');

        expect(app(Lembretes::class)->deRevisao())->toBe(1);

        Notification::assertSentTo($carro->cliente->user, LembreteDeRevisao::class, fn ($n) => $n->meses === 7 && $n->veiculo->is($carro));
        expect($carro->fresh()->lembrete_revisao_em)->not->toBeNull();
    });

    it('sem o aceite do cliente, nenhum lembrete de revisão', function () {
        $carro = carroDeCliente(aceitaRevisao: false);
        visitaConcluidaEm($carro, '2026-01-01');

        expect(app(Lembretes::class)->deRevisao())->toBe(0);
        Notification::assertNothingSent();
    });

    it('quem veio há pouco tempo, ou nunca veio, não recebe', function () {
        $recente = carroDeCliente(aceitaRevisao: true);
        $nunca = carroDeCliente(aceitaRevisao: true);
        visitaConcluidaEm($recente, '2026-10-01');

        expect(app(Lembretes::class)->deRevisao())->toBe(0);
    });

    it('a visita recente de OUTRO carro do mesmo cliente não protege este', function () {
        $velho = carroDeCliente(aceitaRevisao: true);
        $novo = Veiculo::factory()->create(['cliente_id' => $velho->cliente_id])->fresh();
        visitaConcluidaEm($velho, '2026-01-10');
        visitaConcluidaEm($novo, '2026-12-01');

        expect(app(Lembretes::class)->deRevisao())->toBe(1);
        Notification::assertSentTo($velho->cliente->user, LembreteDeRevisao::class, fn ($n) => $n->veiculo->is($velho));
    });

    it('ordem aberta ou horário marcado pela frente: o cliente já está a caminho', function (string $motivo) {
        $carro = carroDeCliente(aceitaRevisao: true);
        visitaConcluidaEm($carro, '2026-01-10');

        if ($motivo === 'ordem aberta') {
            visitaConcluidaEm($carro, '2026-12-01', StatusOs::Pendente);
        } else {
            marcadoPara($carro, '2026-12-21 09:00');
        }

        expect(app(Lembretes::class)->deRevisao())->toBe(0);
    })->with(['ordem aberta', 'horário marcado']);

    it('um horário que o cliente cancelou não impede o lembrete', function () {
        $carro = carroDeCliente(aceitaRevisao: true);
        visitaConcluidaEm($carro, '2026-01-10');
        marcadoPara($carro, '2026-12-21 09:00')->forceFill(['status' => StatusDoAgendamento::Cancelado])->save();

        expect(app(Lembretes::class)->deRevisao())->toBe(1);
    });

    it('lembra de novo só depois de um período inteiro', function () {
        $carro = carroDeCliente(aceitaRevisao: true);
        visitaConcluidaEm($carro, '2026-01-10');
        $carro->forceFill(['lembrete_revisao_em' => now()->subMonths(2)])->save();

        expect(app(Lembretes::class)->deRevisao())->toBe(0);

        $carro->forceFill(['lembrete_revisao_em' => now()->subMonths(7)])->save();

        expect(app(Lembretes::class)->deRevisao())->toBe(1);
    });

    it('veículo inativo ou conta desativada não recebe', function () {
        $inativo = carroDeCliente(aceitaRevisao: true);
        $desativada = carroDeCliente(aceitaRevisao: true);
        visitaConcluidaEm($inativo, '2026-01-10');
        visitaConcluidaEm($desativada, '2026-01-10');
        $inativo->update(['ativo' => false]);
        $desativada->cliente->user->forceFill(['ativo' => false])->save();

        expect(app(Lembretes::class)->deRevisao())->toBe(0);
    });

    it('cliente excluído não recebe convite de revisão, e nada é marcado', function () {
        $carro = carroDeCliente(aceitaRevisao: true);
        visitaConcluidaEm($carro, '2026-01-10');
        $carro->cliente->delete();

        expect(app(Lembretes::class)->deRevisao())->toBe(0)
            ->and($carro->fresh()->lembrete_revisao_em)->toBeNull();
    });

    it('a reivindicação é atômica: se outra execução marcou antes, esta não envia', function () {
        $carro = carroDeCliente(aceitaRevisao: true);
        visitaConcluidaEm($carro, '2026-01-10');
        $feito = false;

        DB::listen(function ($consulta) use (&$feito) {
            if (! $feito && str_starts_with($consulta->sql, 'select') && str_contains($consulta->sql, 'from "veiculos"') && str_contains($consulta->sql, 'ultima_visita')) {
                $feito = true;
                DB::table('veiculos')->update(['lembrete_revisao_em' => now()]);
            }
        });

        expect(app(Lembretes::class)->deRevisao())->toBe(0);
        Notification::assertNothingSent();
    });

    it('o prazo vem da configuração', function () {
        $carro = carroDeCliente(aceitaRevisao: true);
        visitaConcluidaEm($carro, '2026-10-01');

        expect(app(Lembretes::class)->deRevisao())->toBe(0);

        config(['oficina.lembretes.revisao_meses' => 2]);

        expect(app(Lembretes::class)->deRevisao())->toBe(1);
    });

    it('a mensagem diz há quantos meses e como parar de receber', function () {
        $carro = carroDeCliente(aceitaRevisao: true);
        $usuario = $carro->cliente->user;

        $mail = (new LembreteDeRevisao($carro, 8))->toMail($usuario);
        $zap = (new LembreteDeRevisao($carro, 8))->toWhatsApp($usuario);

        expect(implode(' ', $mail->introLines))->toContain('Faz 8 meses')->toContain('desmarque a opção')
            ->and($zap)->toContain('Faz 8 meses')->toContain('desmarque em Meu perfil');
    });
});

describe('o comando e o agendamento', function () {
    it('o comando manda os dois tipos e mostra a contagem', function () {
        marcadoPara(carroDeCliente(), '2026-12-08 09:00');
        $velho = carroDeCliente(aceitaRevisao: true);
        visitaConcluidaEm($velho, '2026-01-10');

        $this->artisan('oficina:lembretes')
            ->expectsOutputToContain('Lembretes de horário enviados: 1')
            ->expectsOutputToContain('Lembretes de revisão enviados: 1')
            ->assertSuccessful();
    });

    it('com --simular não envia nem marca', function () {
        $ag = marcadoPara(carroDeCliente(), '2026-12-08 09:00');

        $this->artisan('oficina:lembretes --simular')
            ->expectsOutputToContain('receberiam: 1')
            ->assertSuccessful();

        expect($ag->fresh()->lembrete_enviado_em)->toBeNull();
        Notification::assertNothingSent();
    });

    it('roda todo dia às 8h, sem se sobrepor', function () {
        $evento = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'oficina:lembretes'));

        expect($evento)->not->toBeNull()
            ->and($evento->expression)->toBe('0 8 * * *')
            ->and($evento->withoutOverlapping)->toBeTrue();
    });
});

describe('o aceite dos lembretes de revisão em Meu perfil', function () {
    function salvarLembretes(User $usuario, array $extra = [])
    {
        return test()->actingAs($usuario)->put('/meu-perfil', ['name' => $usuario->name, 'telefone' => $usuario->telefone, ...$extra]);
    }

    it('marcar grava o aceite com a data; desmarcar tira', function () {
        $cliente = usuarioCom(CodigoPerfil::Cliente);

        salvarLembretes($cliente, ['lembretes_revisao' => '1'])->assertSessionHas('sucesso');
        expect($cliente->fresh()->lembretes_revisao_em)->not->toBeNull();

        salvarLembretes($cliente->fresh())->assertSessionHas('sucesso');
        expect($cliente->fresh()->lembretes_revisao_em)->toBeNull();
    });

    it('continuar aceitando mantém a data original', function () {
        $cliente = usuarioCom(CodigoPerfil::Cliente);
        $cliente->forceFill(['lembretes_revisao_em' => now()->subMonths(3)->startOfSecond()])->save();
        $antes = $cliente->fresh()->lembretes_revisao_em;

        salvarLembretes($cliente->fresh(), ['lembretes_revisao' => '1', 'endereco' => 'Rua Nova, 1']);

        expect($cliente->fresh()->lembretes_revisao_em->equalTo($antes))->toBeTrue();
    });

    it('é um consentimento à parte: o WhatsApp não liga os lembretes, nem o contrário', function () {
        $cliente = usuarioCom(CodigoPerfil::Cliente);

        salvarLembretes($cliente, ['telefone' => '(11) 98765-4321', 'aviso_whatsapp' => '1']);

        expect($cliente->fresh()->aviso_whatsapp_em)->not->toBeNull()
            ->and($cliente->fresh()->lembretes_revisao_em)->toBeNull();

        salvarLembretes($cliente->fresh(), ['telefone' => '(11) 98765-4321', 'lembretes_revisao' => '1']);

        expect($cliente->fresh()->aviso_whatsapp_em)->toBeNull()
            ->and($cliente->fresh()->lembretes_revisao_em)->not->toBeNull();
    });

    it('trocar o telefone não desfaz o aceite dos lembretes (que vão por e-mail também)', function () {
        $cliente = usuarioCom(CodigoPerfil::Cliente);
        $cliente->forceFill(['telefone' => '(11) 98765-4321', 'lembretes_revisao_em' => now()])->save();

        salvarLembretes($cliente->fresh(), ['telefone' => '(21) 99999-0000', 'lembretes_revisao' => '1']);

        expect($cliente->fresh()->lembretes_revisao_em)->not->toBeNull();
    });

    it('o aceite não entra por atribuição em massa', function () {
        $cliente = usuarioCom(CodigoPerfil::Cliente);

        $cliente->update(['lembretes_revisao_em' => now()]);

        expect($cliente->fresh()->lembretes_revisao_em)->toBeNull();
    });

    it('a tela mostra a opção marcada e desde quando', function () {
        $cliente = usuarioCom(CodigoPerfil::Cliente);
        $cliente->forceFill(['lembretes_revisao_em' => now()])->save();

        $this->actingAs($cliente)->get('/meu-perfil')
            ->assertOk()
            ->assertSee('Quero receber lembretes de revisão')
            ->assertSeeText('Aceito em '.now()->format('d/m/Y'));
    });
});
