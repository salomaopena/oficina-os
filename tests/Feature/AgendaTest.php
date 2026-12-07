<?php

use App\Agenda\Agenda;
use App\Agenda\Horarios;
use App\Enums\CodigoPerfil;
use App\Enums\Permissao;
use App\Enums\StatusDoAgendamento;
use App\Enums\StatusOs;
use App\Exceptions\RegraDaOficina;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\Modelo;
use App\Models\OrdemServico;
use App\Models\User;
use App\Models\Veiculo;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Once;

// Hoje, nos testes, é segunda-feira, 7h: a oficina ainda não abriu.
beforeEach(function () {
    $this->travelTo('2026-12-07 07:00:00');
    config(['oficina.agenda.vagas' => 3]);
    Modelo::count() || Modelo::factory()->create();
});

/** Um cliente com um carro ativo. */
function umCarro(?Cliente $cliente = null): Veiculo
{
    return Veiculo::factory()->create(['cliente_id' => ($cliente ?? Cliente::factory()->create())->id])->fresh();
}

function marcarNaAgenda(Veiculo $carro, string $dia, string $hora, array $extra = [])
{
    return test()->post('/agenda', [
        'cliente_id' => $carro->cliente_id,
        'veiculo_id' => $carro->id,
        'dia' => $dia,
        'hora' => $hora,
        'motivo' => 'Barulho na suspensão',
        ...$extra,
    ]);
}

/** Marca direto pelo serviço, sem passar pela tela. */
function agendado(Veiculo $carro, string $quando, ?User $quem = null): Agendamento
{
    return app(Agenda::class)->marcar($carro->cliente, $carro, CarbonImmutable::parse($quando), 'Revisão', $quem ?? User::factory()->create());
}

function recusaCom(callable $acao, string $trecho): void
{
    expect($acao)->toThrow(RegraDaOficina::class, $trecho);
}

describe('o calendário da oficina', function () {
    it('não atende no domingo', function () {
        expect(Horarios::expediente(CarbonImmutable::parse('2026-12-13')))->toBeNull()
            ->and(Horarios::inicios(CarbonImmutable::parse('2026-12-13')))->toBeEmpty();
    });

    it('de segunda a sexta atende das 8h às 18h; o sábado fecha ao meio-dia', function () {
        [$abre, $fecha] = Horarios::expediente(CarbonImmutable::parse('2026-12-07'));
        [, $fechaSabado] = Horarios::expediente(CarbonImmutable::parse('2026-12-12'));

        expect($abre->format('H:i'))->toBe('08:00')
            ->and($fecha->format('H:i'))->toBe('18:00')
            ->and($fechaSabado->format('H:i'))->toBe('12:00');
    });

    it('o último horário é o que ainda termina dentro do expediente', function () {
        $semana = Horarios::inicios(CarbonImmutable::parse('2026-12-07'));
        $sabado = Horarios::inicios(CarbonImmutable::parse('2026-12-12'));

        expect($semana->first()->format('H:i'))->toBe('08:00')
            ->and($semana->last()->format('H:i'))->toBe('17:00')
            ->and($semana)->toHaveCount(19)
            ->and($sabado->last()->format('H:i'))->toBe('11:00');
    });
});

describe('marcar um horário', function () {
    it('grava com o fim calculado, como agendado, e volta para o dia marcado', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $carro = umCarro();

        marcarNaAgenda($carro, '2026-12-08', '09:00')
            ->assertRedirect('/agenda?dia=2026-12-08')
            ->assertSessionHas('sucesso');

        $ag = Agendamento::sole();
        expect($ag->inicio->format('Y-m-d H:i'))->toBe('2026-12-08 09:00')
            ->and($ag->fim->format('H:i'))->toBe('10:00')
            ->and($ag->status)->toBe(StatusDoAgendamento::Agendado)
            ->and($ag->user_id)->toBe($atendente->id)
            ->and($ag->cliente_id)->toBe($carro->cliente_id);
    });

    it('recusa o que está fora do expediente, e o motivo aparece', function (string $dia, string $hora) {
        entrarComo(CodigoPerfil::Atendente);

        marcarNaAgenda(umCarro(), $dia, $hora)->assertSessionHas('erro');

        expect(Agendamento::count())->toBe(0);
    })->with([
        'antes de abrir' => ['2026-12-08', '07:30'],
        'terminaria depois de fechar' => ['2026-12-08', '17:30'],
        'depois de fechar' => ['2026-12-08', '19:00'],
        'domingo' => ['2026-12-13', '09:00'],
        'sábado depois do meio-dia' => ['2026-12-12', '11:30'],
        'fora do passo de 30 minutos' => ['2026-12-08', '09:15'],
    ]);

    it('não marca no passado, nem num horário que já passou hoje', function () {
        entrarComo(CodigoPerfil::Atendente);
        $this->travelTo('2026-12-07 10:00:00');

        marcarNaAgenda(umCarro(), '2026-12-07', '09:00')->assertSessionHas('erro');
        marcarNaAgenda(umCarro(), '2026-12-06', '09:00')->assertSessionHasErrors('dia');

        marcarNaAgenda(umCarro(), '2026-12-07', '11:00')->assertSessionHas('sucesso');
    });

    it('o carro tem de ser do cliente e estar ativo', function () {
        entrarComo(CodigoPerfil::Atendente);
        $carro = umCarro();
        $outro = umCarro();

        marcarNaAgenda($carro, '2026-12-08', '09:00', ['cliente_id' => $outro->cliente_id])->assertSessionHasErrors('veiculo_id');

        $carro->update(['ativo' => false]);
        marcarNaAgenda($carro, '2026-12-08', '09:00')->assertSessionHasErrors('veiculo_id');

        expect(Agendamento::count())->toBe(0);
    });

    it('a regra do carro vale também no serviço, sem passar pela tela', function () {
        $carro = umCarro();
        $outroCliente = Cliente::factory()->create();

        recusaCom(fn () => app(Agenda::class)->marcar($outroCliente, $carro, CarbonImmutable::parse('2026-12-08 09:00'), 'x', User::factory()->create()), 'não é deste cliente');
    });

    it('o mesmo carro não fica em dois horários que se cruzam', function () {
        $carro = umCarro();
        agendado($carro, '2026-12-08 09:00');

        recusaCom(fn () => agendado($carro, '2026-12-08 09:30'), 'já tem um horário');
        recusaCom(fn () => agendado($carro, '2026-12-08 09:00'), 'já tem um horário');

        // O horário seguinte não se cruza: 9h–10h termina quando 10h–11h começa.
        expect(agendado($carro, '2026-12-08 10:00'))->toBeInstanceOf(Agendamento::class);
    });

    it('o motivo é obrigatório e tem limite', function () {
        entrarComo(CodigoPerfil::Atendente);

        marcarNaAgenda(umCarro(), '2026-12-08', '09:00', ['motivo' => ''])->assertSessionHasErrors('motivo');
        marcarNaAgenda(umCarro(), '2026-12-08', '09:00', ['motivo' => str_repeat('a', 201)])->assertSessionHasErrors('motivo');
    });
});

describe('o que um formulário não decide', function () {
    it('o status não entra por atribuição em massa: todo horário nasce agendado', function () {
        $carro = umCarro();

        $ag = Agendamento::create([
            'cliente_id' => $carro->cliente_id,
            'veiculo_id' => $carro->id,
            'inicio' => '2026-12-08 09:00',
            'fim' => '2026-12-08 10:00',
            'motivo' => 'x',
            'user_id' => User::factory()->create()->id,
            'status' => 'compareceu',
        ]);

        expect($ag->fresh()->status)->toBe(StatusDoAgendamento::Agendado);
    });

    it('mandar "status" ao marcar pela tela também não muda nada', function () {
        entrarComo(CodigoPerfil::Atendente);

        marcarNaAgenda(umCarro(), '2026-12-08', '09:00', ['status' => 'compareceu']);

        expect(Agendamento::sole()->status)->toBe(StatusDoAgendamento::Agendado);
    });
});

describe('as vagas', function () {
    beforeEach(fn () => config(['oficina.agenda.vagas' => 2]));

    it('lotado é lotado: a terceira marcação é recusada', function () {
        agendado(umCarro(), '2026-12-08 09:00');
        agendado(umCarro(), '2026-12-08 09:00');

        recusaCom(fn () => agendado(umCarro(), '2026-12-08 09:00'), 'lotado');
        // 9h30 ainda cruza com os dois que estão na oficina até as 10h.
        recusaCom(fn () => agendado(umCarro(), '2026-12-08 09:30'), 'lotado');

        // Às 10h os dois já saíram.
        expect(agendado(umCarro(), '2026-12-08 10:00'))->toBeInstanceOf(Agendamento::class);
    });

    it('só conta quem está na oficina ao mesmo tempo, não quem apenas cruza a visita', function () {
        // A: 8h30–9h30 e B: 9h30–10h30 nunca estão juntos. O novo, 9h–10h, pega um de cada vez.
        agendado(umCarro(), '2026-12-08 08:30');
        agendado(umCarro(), '2026-12-08 09:30');

        expect(Horarios::vagasLivres(CarbonImmutable::parse('2026-12-08 09:00')))->toBe(1)
            ->and(agendado(umCarro(), '2026-12-08 09:00'))->toBeInstanceOf(Agendamento::class);
    });

    it('quem cancelou ou faltou devolve a vaga; quem já compareceu também', function (StatusDoAgendamento $status) {
        $primeiro = agendado(umCarro(), '2026-12-08 09:00');
        agendado(umCarro(), '2026-12-08 09:00');
        recusaCom(fn () => agendado(umCarro(), '2026-12-08 09:00'), 'lotado');

        $primeiro->forceFill(['status' => $status])->save();

        expect(agendado(umCarro(), '2026-12-08 09:00'))->toBeInstanceOf(Agendamento::class);
    })->with([StatusDoAgendamento::Cancelado, StatusDoAgendamento::Faltou, StatusDoAgendamento::Compareceu]);

    it('a quantidade de vagas vem da configuração', function () {
        config(['oficina.agenda.vagas' => 1]);
        agendado(umCarro(), '2026-12-08 09:00');

        recusaCom(fn () => agendado(umCarro(), '2026-12-08 09:00'), 'lotado');
    });

    it('se a agenda estiver trancada por outra marcação, avisa em vez de marcar sem conferir', function () {
        Cache::partialMock()->shouldReceive('lock')->andThrow(new LockTimeoutException);

        recusaCom(fn () => agendado(umCarro(), '2026-12-08 09:00'), 'ocupada');

        expect(Agendamento::count())->toBe(0);
    });
});

describe('cancelar e dar falta', function () {
    it('cancelar e faltar mudam o status', function (string $status, StatusDoAgendamento $esperado) {
        entrarComo(CodigoPerfil::Atendente);
        $ag = agendado(umCarro(), '2026-12-08 09:00');

        $this->patch("/agenda/{$ag->getRouteKey()}/status", ['status' => $status])
            ->assertRedirect('/agenda?dia=2026-12-08')
            ->assertSessionHas('sucesso');

        expect($ag->fresh()->status)->toBe($esperado);
    })->with([
        'cancelar' => ['cancelado', StatusDoAgendamento::Cancelado],
        'faltou' => ['faltou', StatusDoAgendamento::Faltou],
    ]);

    it('"compareceu" não se escolhe aqui: só a abertura da ordem o grava', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ag = agendado(umCarro(), '2026-12-08 09:00');

        $this->patch("/agenda/{$ag->getRouteKey()}/status", ['status' => 'compareceu'])->assertSessionHasErrors('status');
        $this->patch("/agenda/{$ag->getRouteKey()}/status", ['status' => 'agendado'])->assertSessionHasErrors('status');

        expect($ag->fresh()->status)->toBe(StatusDoAgendamento::Agendado);
    });

    it('quem já foi encerrado não muda de novo', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ag = agendado(umCarro(), '2026-12-08 09:00');
        $ag->forceFill(['status' => StatusDoAgendamento::Cancelado])->save();

        $this->patch("/agenda/{$ag->getRouteKey()}/status", ['status' => 'faltou'])->assertForbidden();

        expect($ag->fresh()->status)->toBe(StatusDoAgendamento::Cancelado);
    });

    it('o serviço também recusa encerrar duas vezes', function () {
        $ag = agendado(umCarro(), '2026-12-08 09:00');
        app(Agenda::class)->encerrar($ag, StatusDoAgendamento::Cancelado);

        recusaCom(fn () => app(Agenda::class)->encerrar($ag, StatusDoAgendamento::Faltou), 'já está como Cancelado');
        recusaCom(fn () => app(Agenda::class)->encerrar($ag, StatusDoAgendamento::Compareceu), 'não se escolhe');
    });
});

describe('o cliente chegou: a ordem nasce do horário', function () {
    it('a tela de abrir ordem já vem preenchida com o horário marcado', function () {
        entrarComo(CodigoPerfil::Atendente);
        $carro = umCarro();
        $ag = agendado($carro, '2026-12-08 09:00');

        $this->get('/ordens/nova?agendamento='.$ag->getRouteKey())
            ->assertOk()
            ->assertSee('name="agendamento" value="'.$ag->getRouteKey().'"', false)
            ->assertSee('Revisão')
            ->assertSee($carro->placa)
            ->assertSeeText('Horário marcado para 08/12 às 09:00');
    });

    it('abrir a ordem dá baixa no horário e liga os dois', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $carro = umCarro();
        $ag = agendado($carro, '2026-12-08 09:00');
        $mecanico = usuarioCom(CodigoPerfil::Mecanico)->mecanico;

        $this->post('/ordens', [
            'cliente_id' => $carro->cliente_id,
            'veiculo_id' => $carro->id,
            'mecanico_id' => $mecanico->id,
            'data_entrada' => '2026-12-07',
            'agendamento' => $ag->getRouteKey(),
        ])->assertSessionHasNoErrors();

        $ordem = OrdemServico::sole();
        $ag->refresh();

        expect($ag->status)->toBe(StatusDoAgendamento::Compareceu)
            ->and($ag->ordem_servico_id)->toBe($ordem->id)
            ->and($ordem->status)->toBe(StatusOs::Pendente)
            ->and($ordem->historico()->first()->observacao)->toContain('horário de 08/12 09:00');
    });

    it('um horário de outro carro ou de outro cliente não vale: nenhuma ordem é aberta', function () {
        entrarComo(CodigoPerfil::Atendente);
        $carro = umCarro();
        $ag = agendado($carro, '2026-12-08 09:00');
        $outro = umCarro();
        $mecanico = usuarioCom(CodigoPerfil::Mecanico)->mecanico;

        $this->post('/ordens', [
            'cliente_id' => $outro->cliente_id,
            'veiculo_id' => $outro->id,
            'mecanico_id' => $mecanico->id,
            'data_entrada' => '2026-12-07',
            'agendamento' => $ag->getRouteKey(),
        ])->assertSessionHas('erro');

        expect(OrdemServico::count())->toBe(0)
            ->and($ag->fresh()->status)->toBe(StatusDoAgendamento::Agendado);
    });

    it('um horário já cancelado, ou um código inventado, não abre ordem', function (string $situacao) {
        entrarComo(CodigoPerfil::Atendente);
        $carro = umCarro();
        $ag = agendado($carro, '2026-12-08 09:00');
        $mecanico = usuarioCom(CodigoPerfil::Mecanico)->mecanico;

        $codigo = 'inventado1234567890abcd';

        if ($situacao === 'cancelado') {
            $ag->forceFill(['status' => StatusDoAgendamento::Cancelado])->save();
            $codigo = $ag->getRouteKey();
        }

        $this->post('/ordens', [
            'cliente_id' => $carro->cliente_id,
            'veiculo_id' => $carro->id,
            'mecanico_id' => $mecanico->id,
            'data_entrada' => '2026-12-07',
            'agendamento' => $codigo,
        ])->assertSessionHas('erro');

        expect(OrdemServico::count())->toBe(0);
    })->with(['cancelado', 'inventado']);

    it('sem horário marcado, abrir uma ordem continua como sempre', function () {
        entrarComo(CodigoPerfil::Atendente);
        $carro = umCarro();
        $mecanico = usuarioCom(CodigoPerfil::Mecanico)->mecanico;

        $this->post('/ordens', [
            'cliente_id' => $carro->cliente_id,
            'veiculo_id' => $carro->id,
            'mecanico_id' => $mecanico->id,
            'data_entrada' => '2026-12-07',
        ])->assertSessionHasNoErrors();

        expect(OrdemServico::count())->toBe(1);
    });
});

describe('a tela da agenda', function () {
    it('mostra quem está marcado, as vagas e os botões de quem gerencia', function () {
        entrarComo(CodigoPerfil::Atendente);
        $carro = umCarro();
        agendado($carro, '2026-12-08 09:00');

        $this->get('/agenda?dia=2026-12-08')
            ->assertOk()
            ->assertSeeText($carro->cliente->user->name)
            ->assertSeeText($carro->placa)
            ->assertSeeText('2/3 livres')
            ->assertSeeText('Chegou')
            ->assertSeeText('Cancelar');
    });

    it('um horário lotado aparece como lotado', function () {
        entrarComo(CodigoPerfil::Atendente);
        config(['oficina.agenda.vagas' => 1]);
        agendado(umCarro(), '2026-12-08 09:00');

        $this->get('/agenda?dia=2026-12-08')->assertSeeText('Lotado');
    });

    it('domingo mostra que a oficina não atende', function () {
        entrarComo(CodigoPerfil::Atendente);

        $this->get('/agenda?dia=2026-12-13')->assertOk()->assertSeeText('não atende neste dia');
    });

    it('uma data inválida no endereço volta para hoje, sem erro', function (string $dia) {
        entrarComo(CodigoPerfil::Atendente);

        $this->get('/agenda?dia='.$dia)->assertOk()->assertSeeText('segunda-feira, 07 de dezembro de 2026');
    })->with(['lixo', '2026-13-45', '<script>']);

    it('o nome do cliente com HTML aparece como texto', function () {
        entrarComo(CodigoPerfil::Atendente);
        $carro = umCarro();
        $carro->cliente->user->update(['name' => '<b>Maria</b>']);
        agendado($carro, '2026-12-08 09:00');

        $this->get('/agenda?dia=2026-12-08')->assertDontSee('<b>Maria</b>', false)->assertSee('&lt;b&gt;Maria&lt;/b&gt;', false);
    });

    it('vários horários, um deles encerrado: a tela abre sem consultas escondidas', function () {
        entrarComo(CodigoPerfil::Atendente);
        $primeiro = agendado(umCarro(), '2026-12-08 09:00');
        agendado(umCarro(), '2026-12-08 09:30');
        $primeiro->forceFill(['status' => StatusDoAgendamento::Cancelado])->save();

        $this->get('/agenda?dia=2026-12-08')->assertOk()->assertSeeText('Cancelado');
    });

    it('um horário que virou ordem mostra o link da ordem', function () {
        entrarComo(CodigoPerfil::Atendente);
        $carro = umCarro();
        $ag = agendado($carro, '2026-12-08 09:00');
        agendado(umCarro(), '2026-12-08 09:30');
        $ordem = umaOrdem(['cliente_id' => $carro->cliente_id, 'veiculo_id' => $carro->id]);
        $ag->forceFill(['status' => StatusDoAgendamento::Compareceu, 'ordem_servico_id' => $ordem->id])->save();

        $this->get('/agenda?dia=2026-12-08')->assertOk()->assertSee(route('ordens.show', $ordem), false);
    });

    it('o horário de ontem, já encerrado, não oferece botões', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ag = agendado(umCarro(), '2026-12-08 09:00');
        $ag->forceFill(['status' => StatusDoAgendamento::Faltou])->save();

        $this->get('/agenda?dia=2026-12-08')->assertSeeText('Faltou')->assertDontSeeText('Chegou');
    });
});

describe('quem pode o quê', function () {
    it('o mecânico olha a agenda, mas não marca nem dá baixa', function () {
        entrarComo(CodigoPerfil::Mecanico);
        $ag = agendado(umCarro(), '2026-12-08 09:00');

        $this->get('/agenda?dia=2026-12-08')->assertOk()->assertDontSeeText('Chegou')->assertDontSeeText('Marcar horário');
        $this->get('/agenda/nova')->assertForbidden();
        marcarNaAgenda(umCarro(), '2026-12-08', '10:00')->assertForbidden();
        $this->patch("/agenda/{$ag->getRouteKey()}/status", ['status' => 'cancelado'])->assertForbidden();

        expect($ag->fresh()->status)->toBe(StatusDoAgendamento::Agendado);
    });

    it('o cliente não vê a agenda da oficina', function () {
        entrarComo(CodigoPerfil::Cliente);

        $this->get('/agenda')->assertForbidden();
        $this->get('/agenda/nova')->assertForbidden();
    });

    it('o visitante vai para o login', function () {
        $this->get('/agenda')->assertRedirect('/login');
        $this->post('/agenda')->assertRedirect('/login');
    });

    it('o privilégio manda: sem "marcar", o atendente só olha; com ele, o mecânico marca', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $carro = umCarro();

        $atendente->ajustesDePermissao()->create(['permissao' => Permissao::AgendaGerir->value, 'concedida' => false]);
        Once::flush();

        marcarNaAgenda($carro, '2026-12-08', '09:00')->assertForbidden();
        $this->get('/agenda')->assertOk();

        $mecanico = entrarComo(CodigoPerfil::Mecanico);
        $mecanico->ajustesDePermissao()->create(['permissao' => Permissao::AgendaGerir->value, 'concedida' => true]);
        Once::flush();

        marcarNaAgenda($carro, '2026-12-08', '09:00')->assertSessionHas('sucesso');
    });

    it('o endereço usa código, não o número do banco', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ag = agendado(umCarro(), '2026-12-08 09:00');

        $this->patch("/agenda/{$ag->id}/status", ['status' => 'cancelado'])->assertNotFound();
        $this->patch("/agenda/{$ag->getRouteKey()}/status", ['status' => 'cancelado'])->assertRedirect();
    });
});
