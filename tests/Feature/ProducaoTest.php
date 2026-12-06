<?php

use App\Enums\CodigoPerfil;
use App\Models\Perfil;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PerfilSeeder;
use Illuminate\Support\Facades\Schema;

describe('cabeçalhos de segurança', function () {
    it('acompanham toda resposta', function () {
        $this->get('/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Strict-Transport-Security');
    });

    it('pedem HTTPS ao navegador quando a conexão já é segura', function () {
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
    });
});

describe('o semeador em produção', function () {
    it('não cria nenhuma conta de demonstração', function () {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        expect(User::count())->toBe(0)
            ->and(Perfil::count())->toBeGreaterThan(0);
    });

    it('fora de produção cria as contas de teste', function () {
        $this->seed(DatabaseSeeder::class);

        expect(User::where('email', 'admin@oficina.test')->exists())->toBeTrue();
    });
});

describe('oficina:criar-admin', function () {
    beforeEach(fn () => $this->seed(PerfilSeeder::class));

    it('cria o administrador com o perfil e a senha digitada', function () {
        $this->artisan('oficina:criar-admin')
            ->expectsQuestion('Nome', 'Rita Dona')
            ->expectsQuestion('E-mail', 'rita@exemplo.com')
            ->expectsQuestion('Senha (mínimo 12 caracteres)', 'uma-senha-bem-longa')
            ->assertSuccessful();

        $rita = User::where('email', 'rita@exemplo.com')->first();

        expect($rita->temPerfil(CodigoPerfil::Admin))->toBeTrue()
            ->and(Hash::check('uma-senha-bem-longa', $rita->password))->toBeTrue();
    });

    it('recusa e-mail que já existe', function () {
        User::factory()->create(['email' => 'rita@exemplo.com']);

        $this->artisan('oficina:criar-admin')
            ->expectsQuestion('Nome', 'Rita')
            ->expectsQuestion('E-mail', 'rita@exemplo.com')
            ->assertFailed();

        expect(User::count())->toBe(1);
    });

    it('recusa senha curta', function () {
        $this->artisan('oficina:criar-admin')
            ->expectsQuestion('Nome', 'Rita')
            ->expectsQuestion('E-mail', 'rita@exemplo.com')
            ->expectsQuestion('Senha (mínimo 12 caracteres)', 'curta')
            ->assertFailed();

        expect(User::count())->toBe(0);
    });
});

describe('oficina:verificar', function () {
    function configurarProducao(): void
    {
        config([
            'app.debug' => false,
            'app.key' => 'base64:abc',
            'app.url' => 'https://oficina.exemplo.com.br',
            'session.secure' => true,
            'mail.default' => 'smtp',
            'queue.default' => 'database',
            'oficina.documento' => '12.345.678/0001-90',
        ]);
        app()['env'] = 'production';
        // Uma pasta pública de mentira, já com o "storage" dentro.
        $publica = realpath(sys_get_temp_dir()).'/oficina-publica-'.getmypid();
        @mkdir($publica.'/storage', 0777, true);
        app()->usePublicPath($publica);
    }

    it('aprova uma instalação bem configurada', function () {
        configurarProducao();

        $this->artisan('oficina:verificar')->expectsOutputToContain('Tudo certo')->assertSuccessful();
    });

    it('reprova, item por item, o que ainda está de desenvolvimento', function (string $chave, mixed $valor, string $mensagem) {
        configurarProducao();
        config([$chave => $valor]);

        $this->artisan('oficina:verificar')->expectsOutputToContain($mensagem)->assertFailed();
    })->with([
        'depuração ligada' => ['app.debug', true, 'APP_DEBUG=false'],
        'sem https' => ['app.url', 'http://oficina.exemplo.com.br', 'APP_URL=https'],
        'cookie solto' => ['session.secure', false, 'SESSION_SECURE_COOKIE=true'],
        'e-mail no log' => ['mail.default', 'log', 'MAIL_MAILER=smtp'],
        'fila síncrona' => ['queue.default', 'sync', 'QUEUE_CONNECTION=database'],
        'dados da oficina' => ['oficina.documento', '00.000.000/0001-00', 'OFICINA_CNPJ'],
    ]);

    it('não quebra no primeiro deploy, quando o banco ainda está vazio', function () {
        configurarProducao();

        // Sem a tabela de usuários: é como o servidor está antes da primeira migração.
        Schema::disableForeignKeyConstraints();
        Schema::drop('users');

        $this->artisan('oficina:verificar')->expectsOutputToContain('Tudo certo')->assertSuccessful();
    });

    it('reprova se sobrou uma conta de demonstração', function () {
        configurarProducao();
        User::factory()->create(['email' => 'admin@oficina.test']);

        $this->artisan('oficina:verificar')->expectsOutputToContain('Apague os usuários')->assertFailed();
    });
});
