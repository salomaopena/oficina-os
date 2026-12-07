<?php

use App\Enums\CodigoPerfil;
use App\Enums\FormaPagamento;
use App\Enums\Permissao;
use App\Enums\StatusDoAgendamento;
use App\Enums\StatusOs;
use App\Exceptions\RegraDaOficina;
use App\Models\Agendamento;
use App\Models\Auditoria;
use App\Models\Cliente;
use App\Models\Mecanico;
use App\Models\Modelo;
use App\Models\OrdemServico;
use App\Models\Perfil;
use App\Models\Servico;
use App\Models\User;
use App\Models\Veiculo;
use App\Privacidade\DadosDoTitular;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;

/**
 * Um cliente com a vida inteira na oficina: dados pessoais, um carro, uma ordem concluída com item,
 * pagamento, orçamento aprovado e avaliação, e um horário marcado para o futuro.
 *
 * @return array{usuario: User, cliente: Cliente, veiculo: Veiculo, ordem: OrdemServico, horario: Agendamento}
 */
function clienteCompleto(array $usuario = [], string $documento = '123.456.789-09'): array
{
    Storage::fake('public');
    Storage::disk('public')->put('avatares/dele.png', 'x');

    $user = usuarioCom(CodigoPerfil::Cliente);
    $user->forceFill([
        'name' => 'Joana Titular Souza',
        'email' => 'joana.titular@exemplo.com',
        'telefone' => '(11) 98765-4321',
        'endereco' => 'Rua das Flores, 100',
        'avatar' => 'avatares/dele.png',
        'aviso_whatsapp_em' => now(),
        'lembretes_revisao_em' => now(),
        ...$usuario,
    ])->save();

    $cliente = $user->cliente;
    $cliente->update(['documento' => $documento]);

    // O veículo sorteia um modelo que já exista: precisa haver um.
    Modelo::count() || Modelo::factory()->create();
    $veiculo = Veiculo::factory()->create(['cliente_id' => $cliente->id])->fresh();
    $ordem = umaOrdem(['veiculo_id' => $veiculo->id, 'status' => StatusOs::Concluida, 'data_saida' => today(), 'observacoes' => 'RELATO-DA-JOANA']);
    $ordem->itens()->create(['servico_id' => Servico::factory()->create(['nome' => 'Alinhamento', 'preco' => 200])->id, 'quantidade' => 1, 'preco_unitario' => 200]);
    $ordem->pagamentos()->create(['user_id' => $user->id, 'valor' => 200, 'forma' => FormaPagamento::Pix, 'pago_em' => today()]);
    $orcamento = $ordem->orcamentos()->create(['user_id' => $user->id, 'total' => 200, 'assinatura' => str_repeat('a', 64), 'expira_em' => now()->addDay()]);
    $orcamento->forceFill(['decisao' => 'aprovado', 'decidido_em' => now(), 'decidido_ip' => '203.0.113.9'])->save();
    $ordem->avaliacao()->create(['nota' => 5, 'comentario' => 'COMENTARIO-DA-JOANA']);

    $horario = Agendamento::create([
        'cliente_id' => $cliente->id,
        'veiculo_id' => $veiculo->id,
        'inicio' => now()->addDays(3)->setTime(9, 0),
        'fim' => now()->addDays(3)->setTime(10, 0),
        'motivo' => 'Revisão',
        'user_id' => $user->id,
    ]);

    return compact('user', 'cliente', 'veiculo', 'ordem', 'horario') + ['usuario' => $user];
}

describe('baixar os meus dados', function () {
    it('entrega um arquivo com tudo o que a oficina guarda da pessoa', function () {
        $c = clienteCompleto();
        $this->actingAs($c['user']);

        $resposta = $this->get('/meu-perfil/dados')->assertOk();

        expect($resposta->headers->get('content-disposition'))->toContain('attachment')->toContain('meus-dados-')
            ->and($resposta->headers->get('content-type'))->toContain('application/json');

        $dados = json_decode($resposta->streamedContent(), true);

        expect($dados['conta']['nome'])->toBe('Joana Titular Souza')
            ->and($dados['conta']['email'])->toBe('joana.titular@exemplo.com')
            ->and($dados['conta']['telefone'])->toBe('(11) 98765-4321')
            ->and($dados['conta']['consentimentos']['aviso_por_whatsapp_desde'])->not->toBeNull()
            ->and($dados['cliente']['documento'])->toBe('123.456.789-09')
            ->and($dados['veiculos'])->toHaveCount(1)
            ->and($dados['veiculos'][0]['placa'])->toBe($c['veiculo']->placa)
            ->and($dados['ordens_de_servico'])->toHaveCount(1)
            ->and($dados['ordens_de_servico'][0]['relato'])->toBe('RELATO-DA-JOANA')
            ->and($dados['ordens_de_servico'][0]['itens'][0]['descricao'])->toBe('Alinhamento')
            ->and($dados['ordens_de_servico'][0]['pagamentos'][0]['valor'])->toEqual(200)
            ->and($dados['ordens_de_servico'][0]['orcamentos'][0]['endereco_ip'])->toBe('203.0.113.9')
            ->and($dados['ordens_de_servico'][0]['avaliacao']['comentario'])->toBe('COMENTARIO-DA-JOANA')
            ->and($dados['agendamentos'])->toHaveCount(1)
            ->and($dados['agendamentos'][0]['motivo'])->toBe('Revisão');
    });

    it('não leva a senha, o token, nem os dados de outra pessoa', function () {
        $c = clienteCompleto();
        $outro = clienteCompleto(['name' => 'Outra Pessoa Diferente', 'email' => 'outra@exemplo.com'], '987.654.321-00');
        $c['user']->forceFill(['remember_token' => 'TOKEN-SECRETO'])->save();
        $this->actingAs($c['user']);

        $texto = $this->get('/meu-perfil/dados')->assertOk()->streamedContent();

        expect($texto)->not->toContain('password')->not->toContain('TOKEN-SECRETO')->not->toContain('remember_token')
            ->not->toContain('Outra Pessoa')->not->toContain('outra@exemplo.com')->not->toContain($outro['veiculo']->placa)
            ->and(json_decode($texto, true)['ordens_de_servico'])->toHaveCount(1);
    });

    it('quem não é cliente recebe só a conta, com o resto vazio', function () {
        $admin = entrarComo(CodigoPerfil::Admin);

        $dados = json_decode($this->get('/meu-perfil/dados')->assertOk()->streamedContent(), true);

        expect($dados['conta']['email'])->toBe($admin->email)
            ->and($dados['cliente'])->toBeNull()
            ->and($dados['veiculos'])->toBe([])
            ->and($dados['ordens_de_servico'])->toBe([]);
    });

    it('é só para quem entrou', function () {
        $this->get('/meu-perfil/dados')->assertRedirect('/login');
    });

    it('fica na trilha: quem baixou, e quando', function () {
        $c = clienteCompleto();
        $this->actingAs($c['user'])->get('/meu-perfil/dados')->assertOk();

        $linha = Auditoria::where('evento', 'exportado')->where('entidade', 'usuario')->latest('id')->first();

        expect($linha->registro_id)->toBe($c['user']->id)->and($linha->user_id)->toBe($c['user']->id);
    });

    it('limita a frequência dos pedidos', function () {
        $c = clienteCompleto();
        $this->actingAs($c['user']);

        foreach (range(1, 6) as $_) {
            $this->get('/meu-perfil/dados')->assertOk();
        }

        $this->get('/meu-perfil/dados')->assertStatus(429);
    });

    it('a tela do perfil oferece o botão e diz como pedir a exclusão', function () {
        $c = clienteCompleto();

        $this->actingAs($c['user'])->get('/meu-perfil')->assertOk()
            ->assertSeeText('Baixar meus dados')->assertSee(route('perfil.dados'), false)
            ->assertSeeText('fale com a oficina');
    });
});

describe('a administração entrega os dados do cliente', function () {
    it('o administrador baixa os dados de um cliente, e fica registrado', function () {
        $c = clienteCompleto();
        $admin = entrarComo(CodigoPerfil::Admin);

        $resposta = $this->get("/clientes/{$c['cliente']->getRouteKey()}/dados")->assertOk();
        $dados = json_decode($resposta->streamedContent(), true);

        expect($resposta->headers->get('content-disposition'))->toContain("dados-do-cliente-{$c['cliente']->id}-")
            ->and($dados['conta']['email'])->toBe('joana.titular@exemplo.com');

        $linha = Auditoria::where('evento', 'exportado')->where('entidade', 'cliente')->first();
        expect($linha->registro_id)->toBe($c['cliente']->id)->and($linha->user_id)->toBe($admin->id);
    });

    it('a recepção, o mecânico e o cliente não baixam nem anonimizam', function () {
        $c = clienteCompleto();
        $chave = $c['cliente']->getRouteKey();

        foreach ([CodigoPerfil::Atendente, CodigoPerfil::Mecanico, CodigoPerfil::Cliente] as $perfil) {
            $this->actingAs(usuarioCom($perfil));
            $this->get("/clientes/{$chave}/dados")->assertForbidden();
            $this->post("/clientes/{$chave}/anonimizar", ['confirmacao' => 'ANONIMIZAR'])->assertForbidden();
        }

        expect($c['user']->fresh()->anonimizado_em)->toBeNull();
    });

    it('quem não entrou vai para o login', function () {
        $c = clienteCompleto();

        $this->get("/clientes/{$c['cliente']->getRouteKey()}/dados")->assertRedirect('/login');
        $this->post("/clientes/{$c['cliente']->getRouteKey()}/anonimizar")->assertRedirect('/login');
    });

    it('o privilégio pode ser dado a uma pessoa da recepção', function () {
        $c = clienteCompleto();
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $atendente->ajustesDePermissao()->create(['permissao' => Permissao::DadosGerir->value, 'concedida' => true]);
        Once::flush();

        $this->get("/clientes/{$c['cliente']->getRouteKey()}/dados")->assertOk();
    });

    it('a ficha do cliente mostra os botões só a quem tem o privilégio', function () {
        $c = clienteCompleto();
        $chave = $c['cliente']->getRouteKey();

        $this->actingAs(usuarioCom(CodigoPerfil::Admin))->get("/clientes/{$chave}")->assertOk()
            ->assertSeeText('Exportar os dados do cliente')->assertSeeText('Anonimizar');

        $this->actingAs(usuarioCom(CodigoPerfil::Atendente))->get("/clientes/{$chave}")->assertOk()
            ->assertDontSeeText('Exportar os dados do cliente')->assertDontSee('modal-anonimizar', false);
    });
});

describe('anonimizar', function () {
    it('exige digitar a palavra de confirmação', function () {
        $c = clienteCompleto();
        entrarComo(CodigoPerfil::Admin);
        $url = "/clientes/{$c['cliente']->getRouteKey()}/anonimizar";

        $this->post($url)->assertSessionHasErrors('confirmacao');
        $this->post($url, ['confirmacao' => 'anonimizar'])->assertSessionHasErrors('confirmacao');
        $this->post($url, ['confirmacao' => 'sim'])->assertSessionHasErrors('confirmacao');

        expect($c['user']->fresh()->name)->toBe('Joana Titular Souza');
    });

    it('apaga o que identifica a pessoa', function () {
        $c = clienteCompleto();
        entrarComo(CodigoPerfil::Admin);

        $this->post("/clientes/{$c['cliente']->getRouteKey()}/anonimizar", ['confirmacao' => 'ANONIMIZAR'])
            ->assertRedirect(route('clientes.show', $c['cliente']))->assertSessionHas('sucesso');

        $usuario = $c['user']->fresh();

        expect($usuario->name)->toBe('Cliente anonimizado')
            ->and($usuario->email)->toBe("anonimizado-{$usuario->id}@anonimizado.invalid")
            ->and($usuario->telefone)->toBeNull()
            ->and($usuario->endereco)->toBeNull()
            ->and($usuario->avatar)->toBeNull()
            ->and($usuario->ativo)->toBeFalse()
            ->and($usuario->aviso_whatsapp_em)->toBeNull()
            ->and($usuario->lembretes_revisao_em)->toBeNull()
            ->and($usuario->remember_token)->toBeNull()
            ->and($usuario->anonimizado_em)->not->toBeNull()
            ->and($c['cliente']->fresh()->documento)->toBeNull();

        Storage::disk('public')->assertMissing('avatares/dele.png');
    });

    it('a conta não entra mais, nem com a senha antiga nem com o e-mail antigo', function () {
        $c = clienteCompleto();
        $c['user']->forceFill(['password' => 'a-senha-antiga-123'])->save();
        entrarComo(CodigoPerfil::Admin);
        $this->post("/clientes/{$c['cliente']->getRouteKey()}/anonimizar", ['confirmacao' => 'ANONIMIZAR']);
        auth()->logout();

        $this->post('/login', ['email' => 'joana.titular@exemplo.com', 'password' => 'a-senha-antiga-123'])->assertSessionHasErrors();
        $this->assertGuest();
        expect(Hash::check('a-senha-antiga-123', $c['user']->fresh()->password))->toBeFalse();
    });

    it('guarda o que a oficina é obrigada a guardar', function () {
        $c = clienteCompleto();
        entrarComo(CodigoPerfil::Admin);

        $this->post("/clientes/{$c['cliente']->getRouteKey()}/anonimizar", ['confirmacao' => 'ANONIMIZAR']);

        $ordem = $c['ordem']->fresh();
        expect($ordem->status)->toBe(StatusOs::Concluida)
            ->and((float) $ordem->total)->toBe(200.0)
            ->and($ordem->itens()->count())->toBe(1)
            ->and($ordem->pagamentos()->count())->toBe(1)
            ->and((float) $ordem->pagamentos()->first()->valor)->toBe(200.0)
            ->and($ordem->avaliacao->nota)->toBe(5)
            ->and(Veiculo::find($c['veiculo']->id))->not->toBeNull();
    });

    it('limpa os rastros que vivem fora do cadastro', function () {
        $c = clienteCompleto();
        $admin = entrarComo(CodigoPerfil::Admin);
        DB::table('sessions')->insert(['id' => 'sessao-dela', 'user_id' => $c['user']->id, 'ip_address' => '203.0.113.9', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()]);
        DB::table('password_reset_tokens')->insert(['email' => 'joana.titular@exemplo.com', 'token' => 'x', 'created_at' => now()]);
        Auditoria::query()->toBase()->insert(['user_id' => $c['user']->id, 'evento' => 'alterado', 'entidade' => 'ordem', 'registro_id' => 1, 'ip' => '203.0.113.9', 'created_at' => now()]);

        $this->post("/clientes/{$c['cliente']->getRouteKey()}/anonimizar", ['confirmacao' => 'ANONIMIZAR']);

        expect($c['ordem']->orcamentos()->first()->decidido_ip)->toBeNull()
            ->and($c['ordem']->avaliacao()->first()->comentario)->toBeNull()
            ->and(DB::table('sessions')->where('id', 'sessao-dela')->exists())->toBeFalse()
            ->and(DB::table('password_reset_tokens')->where('email', 'joana.titular@exemplo.com')->exists())->toBeFalse()
            ->and(Auditoria::where('user_id', $c['user']->id)->whereNotNull('ip')->count())->toBe(0)
            // ...mas a linha em si fica: quem fez o quê continua sabido, só o endereço IP some.
            ->and(Auditoria::where('user_id', $c['user']->id)->count())->toBeGreaterThan(0)
            ->and(Auditoria::where('user_id', $admin->id)->whereNotNull('ip')->count())->toBeGreaterThan(0);
    });

    it('a trilha não guarda os dados pessoais, nem antes nem depois', function () {
        $c = clienteCompleto();
        entrarComo(CodigoPerfil::Admin);
        $this->post("/clientes/{$c['cliente']->getRouteKey()}/anonimizar", ['confirmacao' => 'ANONIMIZAR']);

        $trilha = json_encode(Auditoria::all()->toArray());

        expect($trilha)->not->toContain('Joana Titular')->not->toContain('joana.titular')->not->toContain('98765')->not->toContain('123.456.789')
            ->and(Auditoria::where('evento', 'anonimizado')->where('entidade', 'cliente')->where('registro_id', $c['cliente']->id)->count())->toBe(1);
    });

    it('cancela os horários que ainda estavam marcados, e só esses', function () {
        $c = clienteCompleto();
        $passado = Agendamento::create([
            'cliente_id' => $c['cliente']->id, 'veiculo_id' => $c['veiculo']->id,
            'inicio' => now()->subDays(5)->setTime(9, 0), 'fim' => now()->subDays(5)->setTime(10, 0),
            'motivo' => 'Antigo', 'user_id' => $c['user']->id,
        ]);
        $passado->forceFill(['status' => StatusDoAgendamento::Compareceu])->save();
        entrarComo(CodigoPerfil::Admin);

        $this->post("/clientes/{$c['cliente']->getRouteKey()}/anonimizar", ['confirmacao' => 'ANONIMIZAR']);

        expect($c['horario']->fresh()->status)->toBe(StatusDoAgendamento::Cancelado)
            ->and($passado->fresh()->status)->toBe(StatusDoAgendamento::Compareceu);
    });

    it('recusa se há ordem em aberto, e nada muda', function () {
        $c = clienteCompleto();
        umaOrdem(['veiculo_id' => $c['veiculo']->id, 'status' => StatusOs::EmAndamento, 'data_saida' => null]);
        entrarComo(CodigoPerfil::Admin);

        $this->post("/clientes/{$c['cliente']->getRouteKey()}/anonimizar", ['confirmacao' => 'ANONIMIZAR'])
            ->assertSessionHas('erro', 'Há ordem de serviço em aberto. Conclua ou cancele antes de anonimizar.');

        expect($c['user']->fresh()->name)->toBe('Joana Titular Souza')
            ->and($c['horario']->fresh()->status)->toBe(StatusDoAgendamento::Agendado);
    });

    it('ordem cancelada não impede', function () {
        $c = clienteCompleto();
        umaOrdem(['veiculo_id' => $c['veiculo']->id, 'status' => StatusOs::Cancelada, 'data_saida' => null]);
        entrarComo(CodigoPerfil::Admin);

        $this->post("/clientes/{$c['cliente']->getRouteKey()}/anonimizar", ['confirmacao' => 'ANONIMIZAR'])->assertSessionHas('sucesso');
    });

    it('ordem pendente também impede', function () {
        $c = clienteCompleto();
        umaOrdem(['veiculo_id' => $c['veiculo']->id, 'status' => StatusOs::Pendente, 'data_saida' => null]);
        entrarComo(CodigoPerfil::Admin);

        $this->post("/clientes/{$c['cliente']->getRouteKey()}/anonimizar", ['confirmacao' => 'ANONIMIZAR'])->assertSessionHas('erro');

        expect($c['user']->fresh()->anonimizado_em)->toBeNull();
    });

    it('mexe só na pessoa pedida: os rastros de outro cliente ficam como estavam', function () {
        $c = clienteCompleto();
        $outro = clienteCompleto(['name' => 'Outra Pessoa', 'email' => 'outra@exemplo.com'], '987.654.321-00');
        DB::table('sessions')->insert(['id' => 'sessao-do-outro', 'user_id' => $outro['user']->id, 'ip_address' => '198.51.100.7', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()]);
        Auditoria::query()->toBase()->insert(['user_id' => $outro['user']->id, 'evento' => 'alterado', 'entidade' => 'ordem', 'registro_id' => 1, 'ip' => '198.51.100.7', 'created_at' => now()]);
        entrarComo(CodigoPerfil::Admin);

        $this->post("/clientes/{$c['cliente']->getRouteKey()}/anonimizar", ['confirmacao' => 'ANONIMIZAR'])->assertSessionHas('sucesso');

        expect($outro['user']->fresh()->name)->toBe('Outra Pessoa')
            ->and($outro['ordem']->orcamentos()->first()->decidido_ip)->toBe('203.0.113.9')
            ->and($outro['ordem']->avaliacao()->first()->comentario)->toBe('COMENTARIO-DA-JOANA')
            ->and(DB::table('sessions')->where('id', 'sessao-do-outro')->exists())->toBeTrue()
            ->and(Auditoria::where('user_id', $outro['user']->id)->whereNotNull('ip')->count())->toBe(1);
    });

    it('limita também os pedidos da administração', function () {
        $c = clienteCompleto();
        entrarComo(CodigoPerfil::Admin);

        foreach (range(1, 6) as $_) {
            $this->get("/clientes/{$c['cliente']->getRouteKey()}/dados")->assertOk();
        }

        $this->get("/clientes/{$c['cliente']->getRouteKey()}/dados")->assertStatus(429);
    });

    it('recusa a segunda vez', function () {
        $c = clienteCompleto();
        entrarComo(CodigoPerfil::Admin);
        $url = "/clientes/{$c['cliente']->getRouteKey()}/anonimizar";

        $this->post($url, ['confirmacao' => 'ANONIMIZAR'])->assertSessionHas('sucesso');
        $this->post($url, ['confirmacao' => 'ANONIMIZAR'])->assertSessionHas('erro', 'Os dados deste cliente já foram anonimizados.');

        expect(Auditoria::where('evento', 'anonimizado')->count())->toBe(1);
    });

    it('recusa quem também trabalha na oficina', function () {
        $mecanico = usuarioCom(CodigoPerfil::Mecanico, CodigoPerfil::Cliente);
        entrarComo(CodigoPerfil::Admin);

        $this->post("/clientes/{$mecanico->cliente->getRouteKey()}/anonimizar", ['confirmacao' => 'ANONIMIZAR'])
            ->assertSessionHas('erro', 'Esta pessoa também trabalha na oficina: a conta não pode ser anonimizada por aqui.');

        expect($mecanico->fresh()->anonimizado_em)->toBeNull();
    });

    it('recusa quem é mecânico mesmo sem o perfil de equipe vigente', function () {
        $c = clienteCompleto();
        Mecanico_para($c['user']);
        entrarComo(CodigoPerfil::Admin);

        expect(fn () => app(DadosDoTitular::class)->anonimizar($c['cliente']))->toThrow(RegraDaOficina::class);
    });

    it('depois, a ficha avisa, o cadastro não se edita e a conta não volta por "Usuários"', function () {
        $c = clienteCompleto();
        entrarComo(CodigoPerfil::Admin);
        $this->post("/clientes/{$c['cliente']->getRouteKey()}/anonimizar", ['confirmacao' => 'ANONIMIZAR']);

        $this->get("/clientes/{$c['cliente']->getRouteKey()}")->assertOk()
            ->assertSeeText('foram anonimizados em')->assertDontSee('modal-anonimizar', false)
            ->assertDontSeeText('Novo veículo');
        $this->get("/clientes/{$c['cliente']->getRouteKey()}/edit")->assertForbidden();
        $this->put("/clientes/{$c['cliente']->getRouteKey()}", ['name' => 'Voltei', 'email' => 'voltei@exemplo.com'])->assertForbidden();

        $this->get("/usuarios/{$c['user']->getRouteKey()}/edit")->assertRedirect('/usuarios')->assertSessionHas('erro');
        $this->put("/usuarios/{$c['user']->getRouteKey()}", ['name' => 'Voltei', 'email' => 'voltei@exemplo.com', 'ativo' => 1, 'perfis' => [Perfil::where('codigo', CodigoPerfil::Cliente->value)->value('id')]])
            ->assertRedirect('/usuarios')->assertSessionHas('erro');

        expect($c['user']->fresh()->ativo)->toBeFalse()->and($c['user']->fresh()->name)->toBe('Cliente anonimizado');
    });

    it('os dados exportados depois não identificam mais a pessoa', function () {
        $c = clienteCompleto();
        entrarComo(CodigoPerfil::Admin);
        $this->post("/clientes/{$c['cliente']->getRouteKey()}/anonimizar", ['confirmacao' => 'ANONIMIZAR']);

        $texto = json_encode(app(DadosDoTitular::class)->exportar($c['user']->fresh()), JSON_UNESCAPED_UNICODE);

        expect($texto)->not->toContain('Joana')->not->toContain('joana.titular')->not->toContain('98765')->not->toContain('123.456.789')
            ->not->toContain('COMENTARIO-DA-JOANA')->not->toContain('203.0.113.9');
    });

    it('tudo ou nada: se algo falha no meio, nada fica pela metade', function () {
        $c = clienteCompleto();
        entrarComo(CodigoPerfil::Admin);
        // Faz o ÚLTIMO passo (a linha "anonimizado" da trilha) falhar, quando a conta já foi toda alterada.
        DB::statement("create trigger falha_no_fim before insert on auditorias when new.evento = 'anonimizado' begin select raise(abort, 'falhou no fim'); end");

        expect(fn () => app(DadosDoTitular::class)->anonimizar($c['cliente']))->toThrow(QueryException::class);

        expect($c['user']->fresh()->name)->toBe('Joana Titular Souza')
            ->and($c['cliente']->fresh()->documento)->toBe('123.456.789-09')
            ->and($c['horario']->fresh()->status)->toBe(StatusDoAgendamento::Agendado);
    });
});

/** Dá à pessoa um cadastro de mecânico, sem lhe dar o perfil. */
function Mecanico_para(User $usuario): void
{
    Mecanico::factory()->create(['user_id' => $usuario->id]);
}
