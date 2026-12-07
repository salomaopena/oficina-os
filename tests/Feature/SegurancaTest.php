<?php

use App\Enums\CodigoPerfil;
use App\Models\Marca;
use App\Models\Modelo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

describe('autenticação: tudo exige login, menos o que é público', function () {
    it('manda o visitante para o login em qualquer rota protegida', function () {
        // 'dashboard' é o endereço "/": o visitante vê a página pública, quem entrou vê o painel.
        // Os de orçamento também são públicos, mas por outro motivo: o link assinado é a credencial (OrcamentosTest).
        $publicas = ['dashboard', 'login', 'login.store', 'password.request', 'password.email', 'password.reset', 'password.update', 'orcamentos.mostrar', 'orcamentos.decidir', 'avaliacoes.mostrar', 'avaliacoes.responder'];
        $esquecidas = [];

        foreach (Route::getRoutes() as $rota) {
            if (in_array($rota->getName(), $publicas, true) || $rota->uri() === 'up' || str_starts_with($rota->uri(), 'storage')) {
                continue;
            }

            // {ordem}, {marca}...: qualquer número serve, o login é conferido antes de procurar o registro.
            $endereco = '/'.preg_replace('/\{[^}]+\}/', '1', $rota->uri());
            $metodo = $rota->methods()[0];

            $resposta = $this->call($metodo, $endereco);

            if (! $resposta->isRedirect(route('login'))) {
                $esquecidas[] = "$metodo $endereco ({$resposta->status()})";
            }
        }

        expect($esquecidas)->toBe([]);
    });
});

describe('CSRF: um site de fora não age em nome de quem está logado', function () {
    it('recusa um envio sem o token (419)', function () {
        entrarComo(CodigoPerfil::Atendente);

        // Nos testes o Laravel desliga a proteção, para facilitar. Aqui a ligamos de novo.
        $this->app['env'] = 'production';

        $this->post('/marcas', ['nome' => 'Fiat'])->assertStatus(419);
        $this->post('/logout')->assertStatus(419);

        expect(Marca::count())->toBe(0);
    });

    it('aceita o envio quando o token vem junto', function () {
        entrarComo(CodigoPerfil::Atendente);
        $this->app['env'] = 'production';

        $this->withSession(['_token' => 'abc'])
            ->post('/marcas', ['nome' => 'Fiat', '_token' => 'abc'])
            ->assertRedirect();

        expect(Marca::count())->toBe(1);
    });
});

describe('autorização: cada perfil só entra onde pode', function () {
    it('o que é só do administrador', function (CodigoPerfil $perfil, string $endereco) {
        entrarComo($perfil);

        $this->get($endereco)->assertForbidden();
    })->with([CodigoPerfil::Atendente, CodigoPerfil::Mecanico, CodigoPerfil::Cliente])
        ->with(['/servicos', '/mecanicos', '/usuarios', '/usuarios/buscar?termo=maria', '/lixeira', '/relatorios', '/relatorios/exportar', '/especialidades', '/habilidades']);

    it('o que é só da equipe', function (CodigoPerfil $perfil, string $endereco) {
        entrarComo($perfil);

        $this->get($endereco)->assertForbidden();
    })->with([CodigoPerfil::Mecanico, CodigoPerfil::Cliente])
        ->with(['/clientes', '/marcas', '/modelos', '/ordens/nova', '/veiculos/create', '/clientes/buscar?termo=ma']);

    it('um mecânico não se coloca na equipe de uma ordem, nem a de outro', function () {
        $mecanico = entrarComo(CodigoPerfil::Mecanico);
        Modelo::factory()->create();
        $ordem = umaOrdem();

        // Nem sendo de fora da ordem, nem estando nela como apoio: quem monta a equipe é a recepção.
        $this->put("/ordens/{$ordem->getRouteKey()}", ['mecanico_id' => $ordem->mecanico_id, 'apoio' => [$mecanico->mecanico->id]])
            ->assertForbidden();

        $ordem->apoio()->attach($mecanico->mecanico->id);

        $this->put("/ordens/{$ordem->getRouteKey()}", ['mecanico_id' => $mecanico->mecanico->id])->assertForbidden();

        expect($ordem->fresh()->mecanico_id)->not->toBe($mecanico->mecanico->id);
    });

    it('a pesquisa de clientes não é aberta a qualquer logado', function () {
        entrarComo(CodigoPerfil::Cliente);

        $this->getJson('/clientes/buscar?termo=ma')->assertForbidden();
    });
});

describe('mass assignment: o formulário não decide o que não deve', function () {
    it('não deixa a pessoa se promover pelo "meu perfil"', function () {
        $usuario = entrarComo(CodigoPerfil::Cliente);
        $emailOriginal = $usuario->email;

        $this->put('/meu-perfil', [
            'name' => 'Novo Nome',
            // Campos que a tela nem tem. Um curioso envia pelo F12.
            'email' => 'hacker@exemplo.com',
            'ativo' => 0,
            'password' => 'senha-nova-123',
            'perfis' => [1, 2, 3],
        ])->assertSessionHasNoErrors();

        $usuario->refresh();

        expect($usuario->name)->toBe('Novo Nome')
            ->and($usuario->email)->toBe($emailOriginal)
            ->and($usuario->ativo)->toBeTrue()
            ->and(Hash::check('password', $usuario->password))->toBeTrue()
            ->and($usuario->codigosDePerfil()->all())->toBe(['CLIENTE']);
    });
});

describe('XSS: o que um usuário digita nunca vira código', function () {
    it('escapa o nome de uma marca na lista e na janela de edição', function () {
        entrarComo(CodigoPerfil::Atendente);
        Marca::create(['nome' => '"><img src=x onerror=alert(1)>']);

        $this->get('/marcas')
            ->assertOk()
            ->assertDontSee('"><img src=x', false)
            ->assertSee('&quot;&gt;&lt;img src=x onerror=alert(1)&gt;', false);
    });

    it('escapa o relato e as anotações de uma ordem', function () {
        entrarComo(CodigoPerfil::Admin);
        Modelo::factory()->create();
        $ordem = umaOrdem(['observacoes' => '<script>alert("relato")</script>']);
        $this->post("/ordens/{$ordem->getRouteKey()}/anotacoes", ['anotacao' => '<script>alert("nota")</script>']);

        $this->get("/ordens/{$ordem->getRouteKey()}")
            ->assertOk()
            ->assertDontSee('<script>alert', false)
            ->assertSee('&lt;script&gt;alert(&quot;relato&quot;)&lt;/script&gt;', false);
    });

    it('a pesquisa de clientes responde JSON, nunca HTML', function () {
        entrarComo(CodigoPerfil::Atendente);
        $cliente = usuarioCom(CodigoPerfil::Cliente);
        $cliente->update(['name' => '<b>Maria</b>']);

        $this->getJson('/clientes/buscar?termo=Maria')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('0.nome', '<b>Maria</b>'); // o JavaScript usa textContent
    });
});

describe('injeção de SQL', function () {
    it('trata o que vem na busca como texto', function (string $busca) {
        entrarComo(CodigoPerfil::Admin);
        Marca::create(['nome' => 'Fiat']);

        $this->get('/marcas?'.http_build_query(['busca' => $busca]))
            ->assertOk()
            ->assertDontSee('Fiat');
    })->with(["' OR '1'='1", "'; DROP TABLE marcas; --", "\') OR ('1'='1"]);
});

describe('arquivos enviados', function () {
    beforeEach(fn () => Storage::fake('public'));

    it('recusa um arquivo que só se disfarça de imagem', function () {
        entrarComo(CodigoPerfil::Atendente);
        // Um arquivo de verdade no disco, com o nome e o tipo de uma foto, mas o conteúdo é PHP.
        $caminho = realpath(sys_get_temp_dir()).DIRECTORY_SEPARATOR.'falsa.jpg';
        file_put_contents($caminho, '<?php echo shell_exec($_GET["c"]); ?>');
        $falsa = new UploadedFile($caminho, 'foto.jpg', 'image/jpeg', null, true);

        $this->put('/meu-perfil', ['name' => 'Carla', 'avatar' => $falsa])->assertSessionHasErrors('avatar');

        expect(Storage::disk('public')->allFiles())->toBe([]);
    });

    it('guarda a foto com nome aleatório, nunca com o nome que veio', function () {
        entrarComo(CodigoPerfil::Atendente);

        $this->put('/meu-perfil', ['name' => 'Carla', 'avatar' => UploadedFile::fake()->image('../../evil.png')])
            ->assertSessionHasNoErrors();

        $arquivos = Storage::disk('public')->allFiles();

        expect($arquivos)->toHaveCount(1)
            ->and($arquivos[0])->toStartWith('avatares/')->not->toContain('evil');
    });
});

describe('segredos', function () {
    it('não guarda a senha digitada na sessão quando a troca falha', function () {
        entrarComo(CodigoPerfil::Admin);

        $this->from('/meu-perfil')->put('/meu-perfil/senha', [
            'senha_atual' => 'senha-atual-errada',
            'password' => 'nova-senha-123',
            'password_confirmation' => 'outra-coisa',
        ])->assertSessionHasErrors();

        expect(session()->getOldInput())
            ->not->toHaveKey('senha_atual')
            ->not->toHaveKey('password')
            ->not->toHaveKey('password_confirmation');
    });

    it('responde igual para um e-mail que existe e um que não existe', function () {
        $usuario = usuarioCom(CodigoPerfil::Atendente);

        $existe = $this->post('/esqueci-senha', ['email' => $usuario->email]);
        $naoExiste = $this->post('/esqueci-senha', ['email' => 'ninguem@exemplo.com']);

        expect(session('sucesso'))->toBe('Se o e-mail estiver cadastrado, você receberá um link em instantes.');
        expect($existe->status())->toBe($naoExiste->status());
    });
});
