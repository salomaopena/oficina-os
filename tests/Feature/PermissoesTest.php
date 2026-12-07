<?php

use App\Enums\CodigoPerfil;
use App\Enums\Permissao;
use App\Models\Cliente;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PerfilSeeder;
use Illuminate\Support\Once;

/** Dá a mais (true) ou retira (false) um privilégio de uma pessoa. */
function ajustar(User $usuario, Permissao $permissao, bool $concedida): void
{
    $usuario->ajustesDePermissao()->create(['permissao' => $permissao->value, 'concedida' => $concedida]);

    // Num pedido real o usuário é lido de novo; no teste o mesmo objeto atravessa vários pedidos.
    Once::flush();
}

describe('o que cada perfil traz de fábrica', function () {
    it('o administrador tem todos', function () {
        $admin = usuarioCom(CodigoPerfil::Admin);

        foreach (Permissao::cases() as $permissao) {
            expect($admin->pode($permissao))->toBeTrue($permissao->value);
        }
    });

    it('o atendente cuida do balcão, mas não do dinheiro da oficina', function () {
        $atendente = usuarioCom(CodigoPerfil::Atendente);

        expect($atendente->pode(Permissao::ClientesExcluir, Permissao::OrdensCriar, Permissao::PagamentosReceber))->toBeTrue()
            ->and($atendente->pode(Permissao::RelatoriosVer))->toBeFalse()
            ->and($atendente->pode(Permissao::PagamentosEstornar))->toBeFalse()
            ->and($atendente->pode(Permissao::ServicosGerir))->toBeFalse();
    });

    it('o mecânico fotografa e olha a agenda; o cliente só vê veículos', function () {
        $mecanico = usuarioCom(CodigoPerfil::Mecanico);
        $cliente = usuarioCom(CodigoPerfil::Cliente);

        expect($mecanico->permissoes()->all())->toEqualCanonicalizing([Permissao::FotosEnviar->value, Permissao::AgendaVer->value])
            ->and($cliente->permissoes()->all())->toBe([Permissao::VeiculosVer->value]);
    });
});

describe('privilégio dado a mais ou retirado', function () {
    it('o que foi concedido abre a tela', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);

        $this->get('/relatorios')->assertForbidden();

        ajustar($atendente, Permissao::RelatoriosVer, true);

        $this->get('/relatorios')->assertOk();
    });

    it('o que foi retirado fecha a ação, e as outras continuam', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $cliente = Cliente::factory()->create();

        ajustar($atendente, Permissao::ClientesExcluir, false);

        $this->delete("/clientes/{$cliente->getRouteKey()}")->assertForbidden();
        expect($cliente->fresh())->not->toBeNull();

        // Editar não foi retirado.
        $this->get("/clientes/{$cliente->getRouteKey()}/edit")->assertOk();
    });

    it('vale para quem não é da equipe: o mecânico com o privilégio de serviços', function () {
        $mecanico = entrarComo(CodigoPerfil::Mecanico);

        $this->get('/servicos')->assertForbidden();

        ajustar($mecanico, Permissao::ServicosGerir, true);

        $this->get('/servicos')->assertOk();
        // E só isso: o resto do catálogo continua fechado.
        $this->get('/estoque')->assertForbidden();
    });

    it('o administrador não perde nenhum, nem com ajuste gravado', function () {
        $admin = entrarComo(CodigoPerfil::Admin);
        ajustar($admin, Permissao::RelatoriosVer, false);

        $this->get('/relatorios')->assertOk();
    });

    it('o relatório e o faturamento seguem o mesmo privilégio', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);

        $this->get('/')->assertDontSee('Faturamento');

        ajustar($atendente, Permissao::RelatoriosVer, true);

        expect($atendente->fresh()->can('ver-faturamento'))->toBeTrue();
    });

    it('nenhum privilégio libera mexer na conta de quem é da equipe', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        ajustar($atendente, Permissao::ClientesEditar, true);

        $conta = Cliente::factory()->create();
        $conta->user->perfis()->attach(
            usuarioCom(CodigoPerfil::Admin)->perfis->first(), ['inicio' => today()]
        );

        // O cadastro de quem também é administrador continua fora do alcance.
        $this->put("/clientes/{$conta->getRouteKey()}", ['name' => 'Outro', 'email' => 'tomei@exemplo.com'])
            ->assertForbidden();
    });

    it('estornar pode ser concedido a um atendente', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();

        expect($atendente->can('estornar', $ordem))->toBeFalse();

        ajustar($atendente, Permissao::PagamentosEstornar, true);

        expect($atendente->fresh()->can('estornar', $ordem))->toBeTrue();
    });

    it('registrar pagamentos segue o privilégio, para mais e para menos', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $mecanico = usuarioCom(CodigoPerfil::Mecanico);
        $ordem = umaOrdem(['mecanico_id' => $mecanico->mecanico->id]);

        expect($atendente->can('receber', $ordem))->toBeTrue();

        ajustar($atendente, Permissao::PagamentosReceber, false);
        ajustar($mecanico, Permissao::PagamentosReceber, true);

        expect($atendente->fresh()->can('receber', $ordem))->toBeFalse()
            ->and($mecanico->fresh()->can('receber', $ordem))->toBeTrue();
    });

    it('o privilégio não alarga o alcance dos dados: o mecânico edita só a sua ordem', function () {
        $mecanico = entrarComo(CodigoPerfil::Mecanico);
        ajustar($mecanico, Permissao::OrdensEditar, true);

        $minha = umaOrdem(['mecanico_id' => $mecanico->mecanico->id]);
        $dosOutros = umaOrdem();

        expect($mecanico->fresh()->can('update', $minha))->toBeTrue()
            ->and($mecanico->fresh()->can('update', $dosOutros))->toBeFalse();
    });
});

describe('o menu obedece ao privilégio', function () {
    beforeEach(function () {
        $this->seed([PerfilSeeder::class, MenuSeeder::class]);
    });

    it('mostra o item de quem recebeu o privilégio e esconde o de quem perdeu', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $relatorios = route('relatorios.index');
        $clientes = route('clientes.index');

        $this->get('/')->assertSee($clientes)->assertDontSee($relatorios);

        ajustar($atendente, Permissao::RelatoriosVer, true);
        ajustar($atendente, Permissao::ClientesVer, false);

        $this->get('/')->assertSee($relatorios)->assertDontSee($clientes);
    });

    it('o cliente continua vendo veículos e mais nada de cadastro', function () {
        entrarComo(CodigoPerfil::Cliente);

        $this->get('/')->assertSee(route('veiculos.index'))->assertDontSee(route('clientes.index'));
    });
});

describe('a tela do administrador', function () {
    it('só o administrador entra, mesmo com todos os outros privilégios', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        foreach (Permissao::cases() as $permissao) {
            $atendente->ajustesDePermissao()->updateOrCreate(['permissao' => $permissao->value], ['concedida' => true]);
        }
        $alvo = usuarioCom(CodigoPerfil::Mecanico);

        $this->get("/usuarios/{$alvo->getRouteKey()}/permissoes")->assertForbidden();
        $this->put("/usuarios/{$alvo->getRouteKey()}/permissoes", ['permissoes' => ['relatorios.ver']])->assertForbidden();
        $this->get('/usuarios')->assertForbidden();

        expect($alvo->ajustesDePermissao()->count())->toBe(0);
    });

    it('mostra o que vem do perfil, o concedido e o retirado', function () {
        entrarComo(CodigoPerfil::Admin);
        $alvo = usuarioCom(CodigoPerfil::Atendente);
        ajustar($alvo, Permissao::RelatoriosVer, true);
        ajustar($alvo, Permissao::ClientesExcluir, false);

        $this->get("/usuarios/{$alvo->getRouteKey()}/permissoes")
            ->assertOk()
            ->assertSeeText('concedido')
            ->assertSeeText('retirado')
            ->assertSeeText('do perfil')
            ->assertSeeText('Ver relatórios e faturamento');
    });

    it('guarda só o que difere do perfil', function () {
        entrarComo(CodigoPerfil::Admin);
        $alvo = usuarioCom(CodigoPerfil::Atendente);

        // O padrão do atendente, menos "excluir clientes", mais "ver relatórios".
        $marcadas = collect($alvo->permissoesDoPerfil())->pluck('value')
            ->reject(fn ($p) => $p === 'clientes.excluir')
            ->push('relatorios.ver')
            ->all();

        $this->put("/usuarios/{$alvo->getRouteKey()}/permissoes", ['permissoes' => $marcadas])
            ->assertRedirect()
            ->assertSessionHas('sucesso');

        expect($alvo->ajustesDePermissao()->pluck('concedida', 'permissao')->all())
            ->toBe(['clientes.excluir' => false, 'relatorios.ver' => true]);
    });

    it('marcar tudo como o perfil apaga os ajustes antigos', function () {
        entrarComo(CodigoPerfil::Admin);
        $alvo = usuarioCom(CodigoPerfil::Atendente);
        ajustar($alvo, Permissao::RelatoriosVer, true);

        $this->put("/usuarios/{$alvo->getRouteKey()}/permissoes", [
            'permissoes' => collect($alvo->permissoesDoPerfil())->pluck('value')->all(),
        ]);

        expect($alvo->ajustesDePermissao()->count())->toBe(0);
    });

    it('desmarcar tudo retira tudo (caixa desmarcada não envia nada)', function () {
        entrarComo(CodigoPerfil::Admin);
        $alvo = usuarioCom(CodigoPerfil::Atendente);

        $this->put("/usuarios/{$alvo->getRouteKey()}/permissoes", [])->assertSessionHas('sucesso');

        expect($alvo->fresh()->permissoes())->toBeEmpty();
    });

    it('recusa um privilégio que não existe', function () {
        entrarComo(CodigoPerfil::Admin);
        $alvo = usuarioCom(CodigoPerfil::Atendente);

        $this->put("/usuarios/{$alvo->getRouteKey()}/permissoes", ['permissoes' => ['ser.dono']])
            ->assertSessionHasErrors('permissoes.0');

        expect($alvo->ajustesDePermissao()->count())->toBe(0);
    });

    it('não grava ajuste para um administrador', function () {
        entrarComo(CodigoPerfil::Admin);
        $outro = usuarioCom(CodigoPerfil::Admin);

        $this->put("/usuarios/{$outro->getRouteKey()}/permissoes", ['permissoes' => []])->assertSessionHas('erro');

        expect($outro->ajustesDePermissao()->count())->toBe(0);
    });

    it('volta ao padrão do perfil', function () {
        entrarComo(CodigoPerfil::Admin);
        $alvo = usuarioCom(CodigoPerfil::Atendente);
        ajustar($alvo, Permissao::RelatoriosVer, true);
        ajustar($alvo, Permissao::ClientesVer, false);

        $this->delete("/usuarios/{$alvo->getRouteKey()}/permissoes")->assertRedirect();

        expect($alvo->ajustesDePermissao()->count())->toBe(0);
    });

    it('o ajuste vale na hora, sem sair e entrar', function () {
        $admin = entrarComo(CodigoPerfil::Admin);
        $alvo = usuarioCom(CodigoPerfil::Atendente);

        $this->actingAs($alvo)->get('/relatorios')->assertForbidden();

        $this->actingAs($admin)->put("/usuarios/{$alvo->getRouteKey()}/permissoes", [
            'permissoes' => [...collect($alvo->permissoesDoPerfil())->pluck('value')->all(), 'relatorios.ver'],
        ]);

        $this->actingAs(User::find($alvo->id))->get('/relatorios')->assertOk();
    });

    it('apagar a conta leva os ajustes junto', function () {
        $alvo = usuarioCom(CodigoPerfil::Atendente);
        ajustar($alvo, Permissao::RelatoriosVer, true);

        $alvo->forceDelete();

        expect(DB::table('permissao_user')->count())->toBe(0);
    });
});

it('toda rota de cadastro exige algum privilégio, não só um perfil', function () {
    $mecanico = entrarComo(CodigoPerfil::Mecanico);

    foreach (['/clientes', '/marcas', '/modelos', '/servicos', '/mecanicos', '/estoque', '/relatorios', '/receber', '/lixeira'] as $endereco) {
        $this->get($endereco)->assertForbidden();
    }

    expect($mecanico->permissoes()->all())->toEqualCanonicalizing([Permissao::FotosEnviar->value, Permissao::AgendaVer->value]);
});

describe('o painel segue o privilégio de cada cartão', function () {
    it('quem só vê relatórios não recebe um cartão "A receber" que leva a uma tela proibida', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        ajustar($atendente, Permissao::RelatoriosVer, true);

        $this->get('/')->assertOk()->assertSee('Faturamento')->assertDontSee('A receber');
        $this->get('/receber')->assertForbidden();
    });

    it('quem pode ver contas a receber vê o cartão, mesmo sem ver relatórios', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        ajustar($atendente, Permissao::ReceberVer, true);

        $this->get('/')->assertOk()->assertSee('A receber')->assertDontSee('Faturamento');
        $this->get('/receber')->assertOk();
    });
});
