<?php

use App\Enums\CodigoPerfil;
use App\Enums\Permissao;
use App\Enums\StatusOs;
use App\Exceptions\RegraDaOficina;
use App\Models\Avaliacao;
use App\Models\OrdemServico;
use App\Models\Perfil;
use App\Notifications\OrdemConcluida;
use App\Ordens\Avaliacoes;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Once;

/** Uma ordem já concluída, pronta para ser avaliada. */
function ordemConcluida(array $dados = []): OrdemServico
{
    return umaOrdem(['status' => StatusOs::Concluida, 'data_saida' => today(), 'total' => 100, ...$dados]);
}

/** Uma avaliação já registrada, sem passar pela tela. */
function avaliacaoDe(OrdemServico $ordem, int $nota, ?string $comentario = null): Avaliacao
{
    return $ordem->avaliacao()->create(['nota' => $nota, 'comentario' => $comentario]);
}

function avaliar(OrdemServico $ordem, array $dados)
{
    return test()->post(app(Avaliacoes::class)->linkDaResposta($ordem), $dados);
}

describe('o pedido de avaliação', function () {
    it('o aviso de conclusão leva o link assinado, por e-mail e por WhatsApp', function () {
        $ordem = ordemConcluida();
        $cliente = $ordem->cliente->user;
        $cliente->forceFill(['telefone' => '(11) 98765-4321', 'aviso_whatsapp_em' => now()])->save();

        $mail = (new OrdemConcluida($ordem))->toMail($cliente->fresh());
        $zap = (new OrdemConcluida($ordem))->toWhatsApp($cliente->fresh());

        expect(implode(' ', [...$mail->introLines, ...$mail->outroLines]))->toContain('/avaliacao/'.$ordem->getRouteKey().'?')->toContain('signature=')
            ->and($zap)->toContain('/avaliacao/'.$ordem->getRouteKey().'?')->toContain('signature=');
    });

    it('o link do aviso abre a página de avaliação', function () {
        $ordem = ordemConcluida();

        $this->get(app(Avaliacoes::class)->link($ordem))->assertOk()->assertSee('Como foi o atendimento?');
    });

    it('o link vale pelo prazo da configuração e depois deixa de funcionar', function () {
        config(['oficina.avaliacao_dias' => 30]);
        $ordem = ordemConcluida();
        $link = app(Avaliacoes::class)->link($ordem);

        $this->travel(29)->days();
        $this->get($link)->assertOk();

        $this->travel(2)->days();
        $this->get($link)->assertForbidden()->assertSee('Este link não funciona mais');
    });
});

describe('o cliente avalia, sem login', function () {
    it('mostra só o primeiro nome e o carro, e nada de valores nem de bastidores', function () {
        $ordem = ordemConcluida(['total' => 987.65, 'observacoes' => 'RELATO-DO-CLIENTE']);
        $ordem->cliente->user->forceFill(['name' => 'Dr. Ana Souza'])->save();
        $ordem->registrarHistorico(StatusOs::Pendente, StatusOs::Pendente, null, 'ANOTACAO-INTERNA-SECRETA');

        $this->get(app(Avaliacoes::class)->link($ordem))
            ->assertOk()
            ->assertSee('Olá, Ana.')
            ->assertSee($ordem->veiculo->descricao)
            ->assertDontSee('Souza')
            ->assertDontSeeText('987,65')
            ->assertDontSee('ANOTACAO-INTERNA-SECRETA')
            ->assertDontSee('RELATO-DO-CLIENTE');
    });

    it('abrir o link não grava nada: só o envio do formulário', function () {
        $ordem = ordemConcluida();

        $this->get(app(Avaliacoes::class)->link($ordem))->assertOk();

        expect(Avaliacao::count())->toBe(0);
    });

    it('grava a nota e o comentário, registra na ordem e volta para a página', function () {
        $ordem = ordemConcluida();

        avaliar($ordem, ['nota' => 5, 'comentario' => "  Atendimento ótimo!\nVoltarei.  "])
            ->assertRedirect()
            ->assertSessionHas('sucesso');

        $avaliacao = Avaliacao::sole();
        expect($avaliacao->ordem_servico_id)->toBe($ordem->id)
            ->and($avaliacao->nota)->toBe(5)
            ->and($avaliacao->comentario)->toBe("Atendimento ótimo!\nVoltarei.")
            ->and($ordem->historico()->reorder('id', 'desc')->first()->observacao)->toBe('Avaliação do cliente: 5 de 5')
            ->and($ordem->historico()->reorder('id', 'desc')->first()->user_id)->toBeNull();
    });

    it('o comentário é opcional: vazio vira "sem comentário"', function () {
        $ordem = ordemConcluida();

        avaliar($ordem, ['nota' => 4, 'comentario' => '   '])->assertSessionHas('sucesso');

        expect(Avaliacao::sole()->comentario)->toBeNull();
    });

    it('só aceita nota de 1 a 5', function (mixed $nota) {
        $ordem = ordemConcluida();

        avaliar($ordem, ['nota' => $nota])->assertSessionHasErrors('nota');

        expect(Avaliacao::count())->toBe(0);
    })->with([0, 6, -1, 'abc', '', '3.5']);

    it('o comentário tem limite', function () {
        avaliar(ordemConcluida(), ['nota' => 3, 'comentario' => str_repeat('a', 1001)])->assertSessionHasErrors('comentario');
    });

    it('só se avalia o que foi concluído', function (StatusOs $status) {
        $ordem = umaOrdem(['status' => $status]);

        $this->get(app(Avaliacoes::class)->link($ordem))->assertOk()->assertSee('ainda não foi concluída')->assertDontSee('Enviar avaliação');
        avaliar($ordem, ['nota' => 5])->assertSessionHas('erro');

        expect(Avaliacao::count())->toBe(0);
    })->with([StatusOs::Pendente, StatusOs::EmAndamento, StatusOs::Cancelada]);

    it('uma ordem, uma avaliação: a segunda é recusada e a primeira fica como estava', function () {
        $ordem = ordemConcluida();

        avaliar($ordem, ['nota' => 2, 'comentario' => 'Demorou'])->assertSessionHas('sucesso');
        avaliar($ordem, ['nota' => 5, 'comentario' => 'Mudei de ideia'])->assertSessionHas('erro');

        expect(Avaliacao::sole()->nota)->toBe(2);
    });

    it('depois de avaliar, a página mostra o que foi dito, sem formulário', function () {
        $ordem = ordemConcluida();
        avaliar($ordem, ['nota' => 4, 'comentario' => 'Gostei']);

        $this->get(app(Avaliacoes::class)->link($ordem))
            ->assertOk()
            ->assertSee('Você avaliou em')
            ->assertSee('Gostei')
            ->assertDontSee('Enviar avaliação');
    });

    it('a regra vale também no serviço, sem passar pela tela', function () {
        $ordem = ordemConcluida();
        $servico = app(Avaliacoes::class);

        expect(fn () => $servico->registrar($ordem, 9, null))->toThrow(RegraDaOficina::class, 'de 1 a 5')
            ->and(fn () => $servico->registrar(umaOrdem(), 5, null))->toThrow(RegraDaOficina::class, 'concluída');

        $servico->registrar($ordem, 5, null);

        expect(fn () => $servico->registrar($ordem, 5, null))->toThrow(RegraDaOficina::class, 'já foi avaliada');
    });

    it('o banco é a última barreira: duas avaliações da mesma ordem não existem nem por fora', function () {
        $ordem = ordemConcluida();
        $linha = ['ordem_servico_id' => $ordem->id, 'nota' => 5, 'created_at' => now(), 'updated_at' => now()];

        DB::table('avaliacoes')->insert($linha);

        expect(fn () => DB::table('avaliacoes')->insert($linha))->toThrow(QueryException::class);
    });

    it('o comentário com HTML aparece como texto', function () {
        $ordem = ordemConcluida();
        avaliar($ordem, ['nota' => 1, 'comentario' => '<script>alert(1)</script>']);

        $this->get(app(Avaliacoes::class)->link($ordem))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    });
});

describe('o link é a credencial', function () {
    it('sem a assinatura, com a assinatura trocada ou de outra ordem: nada', function () {
        $a = ordemConcluida();
        $b = ordemConcluida();
        $linkA = app(Avaliacoes::class)->link($a);
        $linkDaB = app(Avaliacoes::class)->link($b);

        $this->get('/avaliacao/'.$a->getRouteKey())->assertForbidden();
        $this->get($linkA.'x')->assertForbidden();
        // A assinatura da B colada no endereço da A.
        $this->get('/avaliacao/'.$a->getRouteKey().'?'.parse_url($linkDaB, PHP_URL_QUERY))->assertForbidden();
        $this->post('/avaliacao/'.$a->getRouteKey(), ['nota' => 5])->assertForbidden();

        expect(Avaliacao::count())->toBe(0);
    });

    it('o número do banco no endereço não abre nada, nem assinado', function () {
        $ordem = ordemConcluida();
        $assinado = URL::temporarySignedRoute('avaliacoes.mostrar', now()->addDay(), ['ordem' => $ordem->id]);

        $this->get($assinado)->assertNotFound();
        $this->get("/avaliacao/{$ordem->id}")->assertNotFound();
    });

    it('quem fica tentando links é freado: 30 por minuto', function () {
        foreach (range(1, 30) as $_) {
            $this->get('/avaliacao/'.str_repeat('a', 22))->assertNotFound();
        }

        $this->get('/avaliacao/'.str_repeat('a', 22))->assertStatus(429);
    });

    it('a página não vai para o Google nem entrega o endereço a outros sites', function () {
        $ordem = ordemConcluida();

        $conteudo = $this->get(app(Avaliacoes::class)->link($ordem))->getContent();

        expect($conteudo)->toContain('content="no-referrer"')->toContain('noindex');
    });
});

describe('o que a oficina vê', function () {
    it('só quem tem o privilégio entra: o administrador sim, os outros perfis não', function () {
        $this->get('/avaliacoes')->assertRedirect('/login');

        foreach ([CodigoPerfil::Atendente, CodigoPerfil::Mecanico, CodigoPerfil::Cliente] as $perfil) {
            $this->actingAs(usuarioCom($perfil))->get('/avaliacoes')->assertForbidden();
        }

        $this->actingAs(usuarioCom(CodigoPerfil::Admin))->get('/avaliacoes')->assertOk();
    });

    it('o privilégio pode ser dado a uma pessoa da recepção', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $atendente->ajustesDePermissao()->create(['permissao' => Permissao::AvaliacoesVer->value, 'concedida' => true]);
        Once::flush();

        $this->get('/avaliacoes')->assertOk();
    });

    it('mostra a média, o total e a distribuição', function () {
        entrarComo(CodigoPerfil::Admin);

        foreach ([5, 5, 4, 1] as $nota) {
            avaliacaoDe(ordemConcluida(), $nota);
        }

        $this->get('/avaliacoes')
            ->assertOk()
            ->assertSeeText('3,8')
            ->assertSeeText('4 avaliações');
    });

    it('sem avaliações, diz que ainda não há', function () {
        entrarComo(CodigoPerfil::Admin);

        $this->get('/avaliacoes')->assertOk()->assertSeeText('Ainda sem avaliações')->assertSeeText('Nenhuma avaliação encontrada');
    });

    it('filtra por nota e por "só com comentário"', function () {
        entrarComo(CodigoPerfil::Admin);
        $um = ordemConcluida();
        $cinco = ordemConcluida();
        $mudo = ordemConcluida();
        avaliacaoDe($um, 1, 'COMENTARIO-DA-NOTA-UM');
        avaliacaoDe($cinco, 5, 'COMENTARIO-DA-NOTA-CINCO');
        avaliacaoDe($mudo, 5);

        $this->get('/avaliacoes?nota=1')->assertSee('COMENTARIO-DA-NOTA-UM')->assertDontSee('COMENTARIO-DA-NOTA-CINCO');

        $resposta = $this->get('/avaliacoes?comentario=1');
        $resposta->assertSee('COMENTARIO-DA-NOTA-UM')->assertSee('COMENTARIO-DA-NOTA-CINCO');
        expect(substr_count($resposta->getContent(), 'href="'.route('ordens.show', $mudo).'"'))->toBe(0);

        $this->get('/avaliacoes?nota=9')->assertSessionHasErrors('nota');
    });

    it('nota baixa "pede retorno"; nota boa não', function () {
        entrarComo(CodigoPerfil::Admin);
        avaliacaoDe(ordemConcluida(), 2);

        $this->get('/avaliacoes')->assertSeeText('Pede retorno');

        Avaliacao::query()->update(['nota' => 3]);

        $this->get('/avaliacoes')->assertDontSeeText('Pede retorno');
    });

    it('a média por responsável sempre vem com a quantidade', function () {
        entrarComo(CodigoPerfil::Admin);
        $mecanico = usuarioCom(CodigoPerfil::Mecanico);
        $mecanico->update(['name' => 'Joaquim Chave']);

        foreach ([5, 4] as $nota) {
            avaliacaoDe(ordemConcluida(['mecanico_id' => $mecanico->mecanico->id]), $nota);
        }

        $this->get('/avaliacoes')->assertSeeText('Joaquim Chave')->assertSeeText('4,5')->assertSeeText('(2)');
    });

    it('avaliação de ordem excluída não entra na conta', function () {
        entrarComo(CodigoPerfil::Admin);
        $excluida = ordemConcluida();
        avaliacaoDe($excluida, 1);
        avaliacaoDe(ordemConcluida(), 5);

        $excluida->delete();

        $this->get('/avaliacoes')->assertSeeText('5,0')->assertSeeText('1 avaliação');
    });

    it('o comentário com HTML aparece como texto na lista', function () {
        entrarComo(CodigoPerfil::Admin);
        avaliacaoDe(ordemConcluida(), 1, '<b>ruim</b>');

        $this->get('/avaliacoes')->assertDontSee('<b>ruim</b>', false)->assertSee('&lt;b&gt;ruim&lt;/b&gt;', false);
    });

    it('a ordem mostra a avaliação a quem tem o privilégio, e a esconde de quem não tem', function () {
        $ordem = ordemConcluida();
        avaliacaoDe($ordem, 2, 'FOI-DEMORADO');

        $this->actingAs(usuarioCom(CodigoPerfil::Admin))->get("/ordens/{$ordem->getRouteKey()}")
            ->assertOk()->assertSeeText('Avaliação do cliente')->assertSee('FOI-DEMORADO')->assertSeeText('Pede retorno');

        $this->actingAs(usuarioCom(CodigoPerfil::Atendente))->get("/ordens/{$ordem->getRouteKey()}")
            ->assertOk()->assertDontSeeText('Avaliação do cliente')->assertDontSee('FOI-DEMORADO');

        $dono = $ordem->cliente->user;
        $dono->perfis()->attach(Perfil::firstOrCreate(['codigo' => CodigoPerfil::Cliente->value], ['nome' => CodigoPerfil::Cliente->nome()]), ['inicio' => today()]);
        $this->actingAs($dono->fresh())->get("/ordens/{$ordem->getRouteKey()}")
            ->assertOk()->assertDontSee('FOI-DEMORADO');
    });
});

describe('as regras do serviço, sem passar pela tela', function () {
    it('só aceita nota de 1 a 5, mesmo que a tela falhe', function () {
        $ordem = ordemConcluida();

        foreach ([0, 6, -1] as $nota) {
            expect(fn () => app(Avaliacoes::class)->registrar($ordem, $nota, null))->toThrow(RegraDaOficina::class);
        }

        foreach ([1, 5] as $nota) {
            expect(app(Avaliacoes::class)->registrar(ordemConcluida(), $nota, null)->nota)->toBe($nota);
        }
    });

    it('comentário em branco vira nulo e o texto é aparado', function () {
        expect(app(Avaliacoes::class)->registrar(ordemConcluida(), 4, '  
 ')->comentario)->toBeNull()
            ->and(app(Avaliacoes::class)->registrar(ordemConcluida(), 4, '  ótimo  ')->comentario)->toBe('ótimo');
    });

    it('a validade do link vem da configuração', function () {
        $this->travelTo(now()->startOfDay()->addHours(10));
        $ordem = ordemConcluida();

        config(['oficina.avaliacao_dias' => 3]);
        $link = app(Avaliacoes::class)->link($ordem);

        $this->travelTo(now()->addDays(3)->setTime(23, 0));
        $this->get($link)->assertOk();

        $this->travelTo(now()->addDay());
        $this->get($link)->assertStatus(403);
    });

    it('abrir o link não grava nada', function () {
        $ordem = ordemConcluida();
        $antes = $ordem->fresh()->updated_at;
        $this->travelTo(now()->addHour());

        $this->get(app(Avaliacoes::class)->link($ordem))->assertOk();

        expect($ordem->fresh()->updated_at->equalTo($antes))->toBeTrue()->and(Avaliacao::count())->toBe(0);
    });
});

describe('o resumo da oficina', function () {
    it('o resumo olha todas as avaliações, não só o filtro', function () {
        entrarComo(CodigoPerfil::Admin);
        avaliacaoDe(ordemConcluida(), 5);
        avaliacaoDe(ordemConcluida(), 1);

        $this->get('/avaliacoes?nota=5')->assertSeeText('2 avaliações')->assertSeeText('3,0');
    });

    it('ordem excluída some da lista e da média por responsável', function () {
        entrarComo(CodigoPerfil::Admin);
        $mecanico = usuarioCom(CodigoPerfil::Mecanico);
        $mecanico->update(['name' => 'Fulano Sumido']);
        $excluida = ordemConcluida(['mecanico_id' => $mecanico->mecanico->id]);
        avaliacaoDe($excluida, 1, 'COMENTARIO-DA-EXCLUIDA');
        $excluida->delete();

        $this->get('/avaliacoes')->assertDontSee('COMENTARIO-DA-EXCLUIDA')->assertDontSee('Fulano Sumido');
    });

    it('a média por responsável vem da melhor para a pior', function () {
        entrarComo(CodigoPerfil::Admin);
        $pior = usuarioCom(CodigoPerfil::Mecanico);
        $pior->update(['name' => 'Ana Pior']);
        $melhor = usuarioCom(CodigoPerfil::Mecanico);
        $melhor->update(['name' => 'Zeca Melhor']);
        // A lista mostra a mais recente primeiro: a da pior vem depois, para a ordem do resumo não depender dela.
        avaliacaoDe(ordemConcluida(['mecanico_id' => $melhor->mecanico->id]), 5);
        avaliacaoDe(ordemConcluida(['mecanico_id' => $pior->mecanico->id]), 2);

        $this->get('/avaliacoes')->assertSeeInOrder(['Zeca Melhor', 'Ana Pior']);
    });
});
