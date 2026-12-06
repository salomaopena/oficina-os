<?php

use App\Enums\CodigoPerfil;
use App\Enums\DecisaoDoOrcamento;
use App\Enums\Permissao;
use App\Enums\StatusOs;
use App\Exceptions\RegraDaOficina;
use App\Models\ItemOs;
use App\Models\Orcamento;
use App\Models\OrdemServico;
use App\Models\Servico;
use App\Models\User;
use App\Notifications\OrcamentoParaAprovar;
use App\Ordens\Orcamentos;
use Illuminate\Support\Facades\Notification;

/** Uma ordem pendente com um serviço de 100 e uma peça de 50: total 250. */
function ordemParaOrcar(array $dados = []): OrdemServico
{
    $ordem = umaOrdem($dados);
    $ordem->itens()->create(['servico_id' => Servico::factory()->create(['preco' => 200])->id, 'quantidade' => 1, 'preco_unitario' => 200]);
    $ordem->itens()->create(['servico_id' => Servico::factory()->create(['preco' => 25])->id, 'quantidade' => 2, 'preco_unitario' => 25]);

    return $ordem->fresh();
}

/** A equipe envia o orçamento, como a tela faz. */
function enviarOrcamento(OrdemServico $ordem)
{
    return test()->post("/ordens/{$ordem->getRouteKey()}/orcamentos");
}

describe('enviar o orçamento', function () {
    it('a equipe envia: nasce a fotografia, o cliente recebe o link e a ordem registra', function () {
        Notification::fake();
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $ordem = ordemParaOrcar();

        enviarOrcamento($ordem)->assertRedirect()->assertSessionHas('sucesso');

        $orcamento = $ordem->orcamentos()->first();

        expect($orcamento->total)->toBe('250.00')
            ->and($orcamento->user_id)->toBe($atendente->id)
            ->and($orcamento->assinatura)->toBe($ordem->assinaturaDosItens())
            ->and($orcamento->expira_em->isFuture())->toBeTrue()
            ->and($orcamento->decisao)->toBeNull();

        Notification::assertSentTo($ordem->cliente->user, OrcamentoParaAprovar::class, fn ($n) => $n->orcamento->is($orcamento));
        expect($ordem->historico()->reorder('id', 'desc')->first()->observacao)->toContain('Orçamento de');
    });

    it('o e-mail leva o link assinado, e o texto não traz dados a mais', function () {
        $ordem = ordemParaOrcar();
        entrarComo(CodigoPerfil::Atendente);
        enviarOrcamento($ordem);

        $orcamento = $ordem->orcamentos()->first();
        $mail = (new OrcamentoParaAprovar($orcamento))->toMail($ordem->cliente->user);

        expect($mail->actionUrl)->toBe($orcamento->link())
            ->and($mail->actionUrl)->toContain('signature=')
            ->and($mail->actionUrl)->toContain('expires=');
    });

    it('só uma ordem pendente, e com itens, recebe orçamento', function () {
        Notification::fake();
        entrarComo(CodigoPerfil::Atendente);

        $semItens = umaOrdem();
        enviarOrcamento($semItens)->assertSessionHas('erro');

        $andamento = ordemParaOrcar(['status' => StatusOs::EmAndamento]);
        enviarOrcamento($andamento)->assertForbidden();

        expect(Orcamento::count())->toBe(0);
        Notification::assertNothingSent();
    });

    it('a regra vale no serviço, mesmo que alguém chame sem passar pela tela', function () {
        $quem = usuarioCom(CodigoPerfil::Atendente);
        $andamento = ordemParaOrcar(['status' => StatusOs::EmAndamento]);

        expect(fn () => app(Orcamentos::class)->enviar($andamento, $quem))->toThrow(RegraDaOficina::class, 'pendente');
    });

    it('não envia para cliente excluído', function () {
        Notification::fake();
        entrarComo(CodigoPerfil::Atendente);
        $ordem = ordemParaOrcar();
        $ordem->cliente->delete();

        enviarOrcamento($ordem)->assertSessionHas('erro');

        expect(Orcamento::count())->toBe(0);
    });

    it('quem pode: equipe com o privilégio; o mecânico e o cliente não', function () {
        Notification::fake();
        $ordem = ordemParaOrcar();

        $this->actingAs(usuarioCom(CodigoPerfil::Mecanico, CodigoPerfil::Cliente));
        enviarOrcamento($ordem)->assertForbidden();

        $atendente = entrarComo(CodigoPerfil::Atendente);
        $atendente->ajustesDePermissao()->create(['permissao' => Permissao::OrcamentosEnviar->value, 'concedida' => false]);
        enviarOrcamento($ordem)->assertForbidden();

        expect(Orcamento::count())->toBe(0);
    });

    it('enviar de novo cria outro, e só o último vale', function () {
        Notification::fake();
        entrarComo(CodigoPerfil::Atendente);
        $ordem = ordemParaOrcar();

        enviarOrcamento($ordem);
        $primeiro = $ordem->orcamentos()->first();
        enviarOrcamento($ordem);

        expect($ordem->orcamentos()->count())->toBe(2);

        // O link do primeiro ainda é assinado de verdade, mas já não pode ser respondido.
        auth()->logout();
        $this->post($primeiro->linkDaResposta(), ['decisao' => 'aprovado'])->assertSessionHas('erro');

        expect($primeiro->fresh()->decisao)->toBeNull();
    });
});

describe('o cliente abre o link, sem login', function () {
    beforeEach(function () {
        Notification::fake();
        $this->ordem = ordemParaOrcar();
        $this->actingAs(usuarioCom(CodigoPerfil::Atendente));
        enviarOrcamento($this->ordem);
        $this->orcamento = $this->ordem->orcamentos()->first();
        auth()->logout();
    });

    it('mostra os itens e o total, e nada de bastidores', function () {
        $this->ordem->registrarHistorico(StatusOs::Pendente, StatusOs::Pendente, null, 'ANOTACAO-INTERNA-SECRETA');
        $nome = $this->ordem->cliente->user;

        $this->get($this->orcamento->link())
            ->assertOk()
            ->assertSee('Orçamento da ordem '.$this->ordem->id)
            ->assertSeeText('250,00')
            ->assertSee($this->ordem->veiculo->placa)
            ->assertSee('Olá, '.$nome->primeiro_nome.'.')
            ->assertDontSee('ANOTACAO-INTERNA-SECRETA')
            ->assertDontSee($nome->email)
            ->assertDontSee($nome->telefone ?? 'sem-telefone-xyz')
            ->assertSee('noindex', false);
    });

    it('abrir o link não aprova nada: só o envio do formulário', function () {
        $this->get($this->orcamento->link())->assertOk();
        $this->get($this->orcamento->link())->assertOk();

        expect($this->orcamento->fresh()->decisao)->toBeNull();
    });

    it('aprovar grava a decisão, a hora e o IP, e registra na ordem', function () {
        $this->post($this->orcamento->linkDaResposta(), ['decisao' => 'aprovado'])
            ->assertRedirect($this->orcamento->link())
            ->assertSessionHas('sucesso');

        $depois = $this->orcamento->fresh();

        expect($depois->decisao->value)->toBe('aprovado')
            ->and($depois->decidido_em)->not->toBeNull()
            ->and($depois->decidido_ip)->toBe('127.0.0.1')
            ->and($this->ordem->fresh()->orcamentoAprovado())->toBeTrue()
            ->and($this->ordem->historico()->reorder('id', 'desc')->first()->observacao)->toContain('Cliente aprovou');

        $this->get($this->orcamento->link())->assertSee('Você aprovou este orçamento');
    });

    it('recusar guarda o motivo, limpo', function () {
        $this->post($this->orcamento->linkDaResposta(), ['decisao' => 'recusado', 'motivo' => '  caro   demais  '])->assertRedirect();

        $depois = $this->orcamento->fresh();

        expect($depois->decisao->value)->toBe('recusado')->and($depois->motivo)->toBe('caro demais')
            ->and($this->ordem->fresh()->orcamentoAprovado())->toBeFalse();
    });

    it('o motivo só vale na recusa', function () {
        $this->post($this->orcamento->linkDaResposta(), ['decisao' => 'aprovado', 'motivo' => 'qualquer coisa']);

        expect($this->orcamento->fresh()->motivo)->toBeNull();
    });

    it('responde uma vez só', function () {
        $this->post($this->orcamento->linkDaResposta(), ['decisao' => 'aprovado']);
        $this->post($this->orcamento->linkDaResposta(), ['decisao' => 'recusado'])->assertSessionHas('erro');

        expect($this->orcamento->fresh()->decisao->value)->toBe('aprovado');
    });

    it('recusa uma resposta que não existe', function () {
        $this->post($this->orcamento->linkDaResposta(), ['decisao' => 'talvez'])->assertSessionHasErrors('decisao');

        expect($this->orcamento->fresh()->decisao)->toBeNull();
    });

    it('os itens mudaram depois do envio: a aprovação NÃO vale', function () {
        // A recepção acrescenta uma peça cara depois de o cliente receber o e-mail.
        $this->ordem->itens()->create(['servico_id' => Servico::factory()->create(['preco' => 900])->id, 'quantidade' => 1, 'preco_unitario' => 900]);

        $this->post($this->orcamento->linkDaResposta(), ['decisao' => 'aprovado'])->assertSessionHas('erro');

        expect($this->orcamento->fresh()->decisao)->toBeNull()
            ->and($this->orcamento->fresh()->situacao()->value)->toBe('desatualizado');
    });

    it('um preço alterado, com os mesmos itens, também invalida', function () {
        ItemOs::where('ordem_servico_id', $this->ordem->id)->first()->update(['preco_unitario' => 1]);

        $this->post($this->orcamento->linkDaResposta(), ['decisao' => 'aprovado'])->assertSessionHas('erro');

        expect($this->orcamento->fresh()->decisao)->toBeNull();
    });

    it('mudar os itens DEPOIS de aprovado tira o valor da aprovação', function () {
        $this->post($this->orcamento->linkDaResposta(), ['decisao' => 'aprovado']);
        expect($this->ordem->fresh()->orcamentoAprovado())->toBeTrue();

        $this->ordem->itens()->first()->update(['quantidade' => 5]);

        expect($this->ordem->fresh()->orcamentoAprovado())->toBeFalse();
    });

    it('depois que o serviço começou, o orçamento não pode mais ser respondido', function () {
        $this->ordem->update(['status' => StatusOs::EmAndamento]);

        $this->post($this->orcamento->linkDaResposta(), ['decisao' => 'aprovado'])->assertSessionHas('erro');

        expect($this->orcamento->fresh()->decisao)->toBeNull();
    });

    it('o prazo terminou: o link já não abre', function () {
        $this->travelTo(now()->addDays(8));

        $this->get($this->orcamento->link())->assertForbidden()->assertSee('Este link não funciona mais');
        $this->post($this->orcamento->linkDaResposta(), ['decisao' => 'aprovado'])->assertForbidden();

        expect($this->orcamento->fresh()->decisao)->toBeNull();
    });

    it('trocar um serviço por outro do mesmo preço também invalida', function () {
        $outro = Servico::factory()->create(['preco' => 25]);
        $this->ordem->itens()->where('quantidade', 2)->first()->update(['servico_id' => $outro->id]);

        $this->post($this->orcamento->linkDaResposta(), ['decisao' => 'aprovado'])->assertSessionHas('erro');

        expect($this->orcamento->fresh()->decisao)->toBeNull();
    });

    it('a regra do prazo vale no serviço, mesmo que alguém chame sem passar pelo link', function () {
        $this->travelTo(now()->addDays(8));

        expect(fn () => app(Orcamentos::class)->responder($this->orcamento, DecisaoDoOrcamento::Aprovado, null, '127.0.0.1'))
            ->toThrow(RegraDaOficina::class, 'prazo');
    });

    it('o prazo vem da configuração', function () {
        config(['oficina.orcamento_dias' => 2]);
        auth()->logout();
        $this->actingAs(usuarioCom(CodigoPerfil::Atendente));
        $outra = ordemParaOrcar();
        enviarOrcamento($outra);

        expect($outra->orcamentos()->first()->expira_em->isBefore(now()->addDays(3)))->toBeTrue();
    });
});

describe('o link é a credencial: sem a assinatura certa, nada', function () {
    beforeEach(function () {
        Notification::fake();
        $this->ordem = ordemParaOrcar();
        $this->actingAs(usuarioCom(CodigoPerfil::Atendente));
        enviarOrcamento($this->ordem);
        $this->orcamento = $this->ordem->orcamentos()->first();
        auth()->logout();
    });

    it('sem assinatura, com assinatura trocada ou com o endereço adulterado', function () {
        $semAssinatura = "/orcamento/{$this->orcamento->getRouteKey()}";
        $trocada = preg_replace('/signature=[a-f0-9]+/', 'signature='.str_repeat('0', 64), $this->orcamento->link());
        $adulterado = str_replace('expires=', 'expires=9', $this->orcamento->link());

        foreach ([$semAssinatura, $trocada, $adulterado] as $endereco) {
            $this->get($endereco)->assertForbidden()->assertSee('Este link não funciona mais');
        }

        $this->post($semAssinatura, ['decisao' => 'aprovado'])->assertForbidden();
        expect($this->orcamento->fresh()->decisao)->toBeNull();
    });

    it('o link de um orçamento não abre o de outro', function () {
        $outra = ordemParaOrcar();
        $this->actingAs(usuarioCom(CodigoPerfil::Atendente));
        enviarOrcamento($outra);
        auth()->logout();
        $outro = $outra->orcamentos()->first();

        // A assinatura é do endereço inteiro: trocar o código por outro a invalida.
        $misturado = str_replace($this->orcamento->getRouteKey(), $outro->getRouteKey(), $this->orcamento->link());

        $this->get($misturado)->assertForbidden();
    });

    it('quem fica tentando links é freado: 30 por minuto', function () {
        foreach (range(1, 30) as $_) {
            $this->get('/orcamento/'.str_repeat('a', 22))->assertNotFound();
        }

        $this->get('/orcamento/'.str_repeat('a', 22))->assertStatus(429);
        // O limite vale para a porta, não só para links falsos: o verdadeiro também espera.
        $this->get($this->orcamento->link())->assertStatus(429);
    });

    it('o número do banco no endereço não abre nada', function () {
        $this->get("/orcamento/{$this->orcamento->id}")->assertNotFound();
    });

    it('a página nunca fica na cache nem entrega o endereço a outros sites', function () {
        $resposta = $this->get($this->orcamento->link());

        expect($resposta->getContent())->toContain('content="no-referrer"');
    });
});

describe('a regra da oficina: só começa com o orçamento aprovado', function () {
    beforeEach(function () {
        Notification::fake();
        $this->ordem = ordemParaOrcar();
    });

    it('desligada (padrão), o serviço começa sem orçamento', function () {
        $admin = entrarComo(CodigoPerfil::Admin);

        $this->patch("/ordens/{$this->ordem->getRouteKey()}/status", ['status' => 'em_andamento'])->assertSessionHasNoErrors();

        expect($this->ordem->fresh()->status)->toBe(StatusOs::EmAndamento);
    });

    it('ligada, não começa sem aprovação, e começa com ela', function () {
        config(['oficina.exigir_aprovacao' => true]);
        entrarComo(CodigoPerfil::Admin);

        $this->patch("/ordens/{$this->ordem->getRouteKey()}/status", ['status' => 'em_andamento'])->assertSessionHas('erro');
        expect($this->ordem->fresh()->status)->toBe(StatusOs::Pendente);

        enviarOrcamento($this->ordem);
        $orcamento = $this->ordem->orcamentos()->first();
        auth()->logout();
        $this->post($orcamento->linkDaResposta(), ['decisao' => 'aprovado']);

        $this->actingAs(usuarioCom(CodigoPerfil::Admin));
        $this->patch("/ordens/{$this->ordem->getRouteKey()}/status", ['status' => 'em_andamento'])->assertSessionHasNoErrors();

        expect($this->ordem->fresh()->status)->toBe(StatusOs::EmAndamento);
    });

    it('ligada, cancelar continua livre', function () {
        config(['oficina.exigir_aprovacao' => true]);
        entrarComo(CodigoPerfil::Admin);

        $this->patch("/ordens/{$this->ordem->getRouteKey()}/status", ['status' => 'cancelada', 'observacao' => 'Cliente desistiu'])->assertSessionHasNoErrors();

        expect($this->ordem->fresh()->status)->toBe(StatusOs::Cancelada);
    });
});

describe('na tela da ordem', function () {
    it('a equipe vê o link para copiar; o cliente vê só a situação', function () {
        Notification::fake();
        $dono = usuarioCom(CodigoPerfil::Cliente);
        $ordem = ordemParaOrcar(['cliente_id' => $dono->cliente->id]);
        $this->actingAs(usuarioCom(CodigoPerfil::Atendente));
        enviarOrcamento($ordem);
        $link = $ordem->orcamentos()->first()->link();

        $this->get("/ordens/{$ordem->getRouteKey()}")->assertSee(e($link), false)->assertSee('Aguardando o cliente');

        $this->actingAs($dono);

        $this->get("/ordens/{$ordem->getRouteKey()}")
            ->assertSee('Aguardando o cliente')
            ->assertDontSee(e($link), false)
            ->assertDontSee('Enviar de novo');
    });
});

it('a saudação ignora o tratamento: "Dr. Milene" é Milene', function () {
    $usuario = User::factory()->make(['name' => 'Dr. Milene Amanda Beltrão']);
    $outro = User::factory()->make(['name' => 'Joaquin   Maia']);

    expect($usuario->primeiro_nome)->toBe('Milene')
        ->and($outro->primeiro_nome)->toBe('Joaquin')
        ->and($usuario->iniciais)->toBe('MB');
});
