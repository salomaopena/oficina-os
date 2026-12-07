<?php

use App\Auditoria\Trilha;
use App\Enums\CodigoPerfil;
use App\Enums\Permissao;
use App\Enums\StatusOs;
use App\Models\Auditoria;
use App\Models\Cliente;
use App\Models\OrdemServico;
use App\Models\Pagamento;
use App\Models\Servico;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;

/** A última linha da trilha de um registro. */
function ultimaLinha(string $entidade, int $id): ?Auditoria
{
    return Auditoria::where('entidade', $entidade)->where('registro_id', $id)->latest('id')->first();
}

describe('o que entra na trilha', function () {
    it('registra a criação, com os valores iniciais', function () {
        $servico = Servico::factory()->create(['nome' => 'Alinhamento', 'preco' => 80]);

        $linha = ultimaLinha('servico', $servico->id);

        expect($linha->evento)->toBe('criado')
            ->and($linha->mudancas['nome'])->toBe([null, 'Alinhamento'])
            ->and($linha->mudancas)->toHaveKey('preco');
    });

    it('registra só o que mudou, com o antes e o depois', function () {
        $servico = Servico::factory()->create(['nome' => 'Alinhamento', 'preco' => 80]);
        $servico->update(['preco' => 95]);

        $linha = ultimaLinha('servico', $servico->id);

        expect($linha->evento)->toBe('alterado')
            ->and(array_keys($linha->mudancas))->toBe(['preco'])
            ->and((float) $linha->mudancas['preco'][0])->toBe(80.0)
            ->and((float) $linha->mudancas['preco'][1])->toBe(95.0);
    });

    it('guarda o status da ordem pelo valor que está no banco', function () {
        $ordem = umaOrdem();
        $ordem->forceFill(['status' => StatusOs::EmAndamento])->save();

        expect(ultimaLinha('ordem', $ordem->id)->mudancas['status'])->toBe(['pendente', 'em_andamento']);
    });

    it('um salvamento sem mudança nenhuma não deixa linha', function () {
        $servico = Servico::factory()->create();
        $antes = Auditoria::count();

        $servico->save();
        $servico->touch();

        expect(Auditoria::count())->toBe($antes);
    });

    it('o estoque, que tem o seu livro, fica fora da trilha do cadastro', function () {
        $peca = Servico::factory()->create();
        $antes = Auditoria::count();

        $peca->forceFill(['estoque' => 99])->save();

        expect(Auditoria::count())->toBe($antes);
    });

    it('registra excluir e restaurar', function () {
        $servico = Servico::factory()->create();

        $servico->delete();
        expect(ultimaLinha('servico', $servico->id)->evento)->toBe('excluido');

        $servico->restore();
        expect(ultimaLinha('servico', $servico->id)->evento)->toBe('restaurado');
    });

    it('apagar de vez é um evento à parte', function () {
        $servico = Servico::factory()->create();

        $servico->forceDelete();

        expect(Auditoria::where('registro_id', $servico->id)->where('entidade', 'servico')->pluck('evento')->all())
            ->toBe(['criado', 'apagado']);
    });

    it('registra os pagamentos', function () {
        $pagamento = Pagamento::factory()->for(umaOrdem())->create(['valor' => 120]);

        expect(ultimaLinha('pagamento', $pagamento->id)->evento)->toBe('criado');
    });
});

describe('o que NÃO se guarda', function () {
    it('dado pessoal: o campo aparece, o valor não', function () {
        $cliente = Cliente::factory()->create();
        $cliente->user->update(['name' => 'Nome Secreto Da Silva', 'telefone' => '(11) 98765-4321']);

        $linha = ultimaLinha('usuario', $cliente->user->id);

        expect($linha->evento)->toBe('alterado')
            ->and($linha->mudancas)->toHaveKeys(['name', 'telefone'])
            ->and($linha->mudancas['name'])->toBeNull()
            ->and(json_encode(Auditoria::all()->toArray()))->not->toContain('Nome Secreto')->not->toContain('98765');
    });

    it('a senha nunca entra, nem como valor nem como hash', function () {
        $usuario = User::factory()->create();
        $usuario->update(['password' => 'uma-senha-nova-123']);

        $linha = ultimaLinha('usuario', $usuario->id);

        expect($linha->mudancas)->toHaveKey('password')
            ->and($linha->mudancas['password'])->toBeNull()
            ->and(json_encode(Auditoria::all()->toArray()))->not->toContain('uma-senha-nova')->not->toContain('$2y$');
    });

    it('o token de lembrar de mim não faz barulho', function () {
        $usuario = User::factory()->create();
        $antes = Auditoria::count();

        $usuario->forceFill(['remember_token' => 'abc'])->save();

        expect(Auditoria::count())->toBe($antes);
    });

    it('entrar no sistema não deixa linha: o último acesso muda sempre', function () {
        $usuario = User::factory()->create();
        $antes = Auditoria::count();

        $usuario->forceFill(['ultimo_acesso_em' => now()])->save();

        expect(Auditoria::count())->toBe($antes);
    });

    it('texto muito longo é cortado', function () {
        $ordem = umaOrdem();
        $ordem->update(['observacoes' => str_repeat('x', 5000)]);

        expect(strlen(ultimaLinha('ordem', $ordem->id)->mudancas['observacoes'][1]))->toBeLessThan(300);
    });
});

describe('quem fez', function () {
    it('guarda quem estava logado e o endereço de onde veio', function () {
        $admin = entrarComo(CodigoPerfil::Admin);
        $ordem = umaOrdem();

        $this->patch("/ordens/{$ordem->getRouteKey()}/status", ['status' => 'em_andamento']);

        $linha = Auditoria::where('entidade', 'ordem')->where('registro_id', $ordem->id)->where('evento', 'alterado')->latest('id')->first();

        expect($linha?->user_id)->toBe($admin->id)->and($linha->ip)->toBe('127.0.0.1');
    });

    it('sem ninguém logado (comando, seeder), fica como sistema', function () {
        $servico = Servico::factory()->create();

        expect(ultimaLinha('servico', $servico->id)->user_id)->toBeNull();
    });

    it('a linha sobrevive à conta de quem a gerou', function () {
        $admin = entrarComo(CodigoPerfil::Admin);
        $servico = Servico::factory()->create();

        $admin->forceDelete();

        $linha = ultimaLinha('servico', $servico->id);
        expect($linha)->not->toBeNull()->and($linha->user_id)->toBeNull();
    });
});

describe('a trilha é só de escrita', function () {
    it('não se altera', function () {
        $linha = Trilha::registrar('criado', 'servico', 1);

        expect(fn () => $linha->forceFill(['evento' => 'alterado'])->save())->toThrow(LogicException::class)
            ->and($linha->fresh()->evento)->toBe('criado');
    });

    it('não se apaga', function () {
        $linha = Trilha::registrar('criado', 'servico', 1);

        expect(fn () => $linha->delete())->toThrow(LogicException::class)
            ->and(Auditoria::count())->toBe(1);
    });

    it('anda junto com a transação: se a mudança é desfeita, a linha some', function () {
        $servico = Servico::factory()->create();
        $antes = Auditoria::count();

        try {
            DB::transaction(function () use ($servico) {
                $servico->update(['preco' => 777]);
                throw new RuntimeException('deu errado depois');
            });
        } catch (RuntimeException) {
        }

        expect(Auditoria::count())->toBe($antes);
    });
});

describe('os privilégios de uma pessoa', function () {
    it('registra o que foi dado e o que foi retirado, em palavras', function () {
        $admin = entrarComo(CodigoPerfil::Admin);
        $alvo = usuarioCom(CodigoPerfil::Atendente);
        $marcadas = collect(Permissao::cases())->filter(fn ($p) => in_array(CodigoPerfil::Atendente, $p->padrao(), true))
            ->reject(fn ($p) => $p === Permissao::ClientesExcluir)->map->value->push('relatorios.ver')->values()->all();

        $this->put("/usuarios/{$alvo->getRouteKey()}/permissoes", ['permissoes' => $marcadas])->assertSessionHas('sucesso');

        $linha = ultimaLinha('privilegios', $alvo->id);

        expect($linha->user_id)->toBe($admin->id)
            ->and($linha->mudancas)->toBe([
                'clientes.excluir' => ['padrão', 'retirada'],
                'relatorios.ver' => ['padrão', 'concedida'],
            ]);
    });

    it('salvar sem mudar nada não deixa linha', function () {
        entrarComo(CodigoPerfil::Admin);
        $alvo = usuarioCom(CodigoPerfil::Atendente);
        $padrao = collect($alvo->permissoesDoPerfil())->pluck('value')->all();

        $this->put("/usuarios/{$alvo->getRouteKey()}/permissoes", ['permissoes' => $padrao])->assertSessionHas('sucesso');

        expect(Auditoria::where('entidade', 'privilegios')->count())->toBe(0);
    });

    it('voltar ao padrão registra o que deixou de ser ajuste', function () {
        entrarComo(CodigoPerfil::Admin);
        $alvo = usuarioCom(CodigoPerfil::Atendente);
        $alvo->ajustesDePermissao()->create(['permissao' => 'relatorios.ver', 'concedida' => true]);

        $this->delete("/usuarios/{$alvo->getRouteKey()}/permissoes")->assertSessionHas('sucesso');

        expect(ultimaLinha('privilegios', $alvo->id)->mudancas)->toBe(['relatorios.ver' => ['concedida', 'padrão']]);
    });
});

describe('a tela de auditoria', function () {
    it('é da administração', function () {
        entrarComo(CodigoPerfil::Admin);
        $this->get('/auditoria')->assertOk()->assertSeeText('Auditoria');
    });

    it('a recepção, o mecânico e o cliente não entram', function () {
        foreach ([CodigoPerfil::Atendente, CodigoPerfil::Mecanico, CodigoPerfil::Cliente] as $perfil) {
            $this->actingAs(usuarioCom($perfil))->get('/auditoria')->assertForbidden();
        }
    });

    it('quem não entrou vai para o login', function () {
        $this->get('/auditoria')->assertRedirect('/login');
    });

    it('o privilégio pode ser dado a uma pessoa', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $atendente->ajustesDePermissao()->create(['permissao' => Permissao::AuditoriaVer->value, 'concedida' => true]);
        Once::flush();

        $this->get('/auditoria')->assertOk();
    });

    it('mostra quem fez, o que mudou e marca o que não foi guardado', function () {
        $admin = entrarComo(CodigoPerfil::Admin);
        $admin->update(['name' => 'Chefe Visível']);
        $servico = Servico::factory()->create(['nome' => 'Troca de pastilhas']);
        $servico->update(['preco' => 321]);

        $this->get('/auditoria')
            ->assertOk()
            ->assertSeeText('Chefe Visível')
            ->assertSeeText('preco')
            ->assertSeeText('mudou (valor não registrado)');
    });

    it('filtra por tipo, por ação e pela história de um registro', function () {
        entrarComo(CodigoPerfil::Admin);
        $a = Servico::factory()->create();
        $b = Servico::factory()->create();
        $a->delete();
        $ordem = umaOrdem();

        // As linhas da tabela têm o link "história do registro": é por ele que se distingue o tipo.
        $soOrdens = $this->get('/auditoria?entidade=ordem')->assertOk()->getContent();
        expect($soOrdens)->toContain('entidade=ordem&amp;registro=')->not->toContain('entidade=servico&amp;registro=');

        $exclusoes = $this->get('/auditoria?evento=excluido')->assertOk();
        expect($exclusoes->getContent())->toContain("entidade=servico&amp;registro={$a->id}")->not->toContain("registro={$b->id}\"");

        $historia = $this->get("/auditoria?entidade=servico&registro={$b->id}")->assertOk();
        expect($historia->getContent())->toContain("registro={$b->id}\"")->and($historia->getContent())->not->toContain("registro={$a->id}\"");

        $this->get('/auditoria?entidade=qualquer-coisa')->assertSessionHasErrors('entidade');
        $this->get('/auditoria?evento=x')->assertSessionHasErrors('evento');
        $this->get('/auditoria?registro=abc')->assertSessionHasErrors('registro');
    });

    it('a ação aparece numa etiqueta com a cor certa', function () {
        entrarComo(CodigoPerfil::Admin);
        Servico::factory()->create()->delete();

        $html = $this->get('/auditoria')->assertOk()->getContent();

        expect($html)->toContain('class="badge rounded-pill border bg-danger-subtle text-danger-emphasis border-danger-subtle"')
            ->toContain('class="badge rounded-pill border bg-success-subtle text-success-emphasis border-success-subtle"');
    });

    it('escapa o que veio de fora', function () {
        entrarComo(CodigoPerfil::Admin);
        $ordem = umaOrdem();
        $ordem->update(['observacoes' => '<script>alert(1)</script>']);

        $this->get('/auditoria')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    });

    it('pagina sem consulta a mais por linha', function () {
        entrarComo(CodigoPerfil::Admin);
        $ordens = collect(range(1, 3))->map(fn () => umaOrdem());
        $ordens->each(fn (OrdemServico $o) => $o->update(['observacoes' => 'x']));

        DB::enableQueryLog();
        $this->get('/auditoria')->assertOk();
        $consultas = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from "users"'))->count();

        expect($consultas)->toBeLessThanOrEqual(2);
    });

    it('sem nada registrado, diz isso', function () {
        entrarComo(CodigoPerfil::Admin);
        Auditoria::query()->toBase()->delete();

        $this->get('/auditoria?evento=apagado')->assertOk()->assertSeeText('Nada registrado com este filtro');
    });
});

describe('os detalhes do que se grava', function () {
    it('a criação não leva carimbos, chave nem campos vazios', function () {
        $servico = Servico::factory()->create(['descricao' => null]);

        $mudancas = ultimaLinha('servico', $servico->id)->mudancas;

        expect($mudancas)->not->toHaveKeys(['id', 'created_at', 'updated_at', 'deleted_at', 'descricao']);
    });

    it('a alteração não leva o carimbo de atualização', function () {
        $servico = Servico::factory()->create();
        $this->travelTo(now()->addMinute());

        $servico->update(['preco' => 12.5]);

        expect(array_keys(ultimaLinha('servico', $servico->id)->mudancas))->toBe(['preco']);
    });

    it('excluir não grava lista de mudanças: fica nulo no banco', function () {
        $servico = Servico::factory()->create();
        $servico->delete();

        $bruto = DB::table('auditorias')->where('entidade', 'servico')->where('registro_id', $servico->id)->where('evento', 'excluido')->value('mudancas');

        expect($bruto)->toBeNull();
    });

    it('o documento do cliente também só tem o nome do campo', function () {
        $cliente = Cliente::factory()->create();
        $cliente->update(['documento' => '123.456.789-09']);

        $linha = ultimaLinha('cliente', $cliente->id);

        expect($linha->mudancas)->toBe(['documento' => null])
            ->and(json_encode(Auditoria::all()->toArray()))->not->toContain('123.456.789');
    });

    it('a tela mostra o mais recente primeiro', function () {
        entrarComo(CodigoPerfil::Admin);
        $ordem = umaOrdem();
        $ordem->update(['observacoes' => 'PRIMEIRA-MUDANCA']);
        $ordem->update(['observacoes' => 'SEGUNDA-MUDANCA']);

        $this->get('/auditoria?entidade=ordem&evento=alterado')->assertSeeInOrder(['SEGUNDA-MUDANCA', 'PRIMEIRA-MUDANCA']);
    });

    it('mexer em um privilégio não repete os que já eram ajuste', function () {
        entrarComo(CodigoPerfil::Admin);
        $alvo = usuarioCom(CodigoPerfil::Atendente);
        $alvo->ajustesDePermissao()->create(['permissao' => 'relatorios.ver', 'concedida' => true]);
        $marcadas = collect($alvo->permissoesDoPerfil())->pluck('value')->push('relatorios.ver', 'receber.ver')->all();

        $this->put("/usuarios/{$alvo->getRouteKey()}/permissoes", ['permissoes' => $marcadas])->assertSessionHas('sucesso');

        expect(ultimaLinha('privilegios', $alvo->id)->mudancas)->toBe(['receber.ver' => ['padrão', 'concedida']]);
    });
});
