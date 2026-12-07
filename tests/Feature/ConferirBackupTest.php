<?php

use App\Backup\BancoDeConferencia;
use App\Backup\Conferidor;
use App\Backup\Manifesto;
use App\Enums\CodigoPerfil;
use App\Notifications\BackupFalhou;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;

/** Um banco de conferência de brincadeira: registra o que lhe pediram e devolve as linhas combinadas. */
class BancoDeBrincadeira implements BancoDeConferencia
{
    /** @var list<string> */
    public array $chamadas = [];

    /** @param array<string, int> $linhas */
    public function __construct(
        public array $linhas = [],
        public string $nome = 'conferencia_de_teste',
        public bool $falhaAoCarregar = false,
        public bool $falhaAoApagar = false,
    ) {}

    public function nome(): string
    {
        return $this->nome;
    }

    public function criar(): void
    {
        $this->chamadas[] = 'criar';
    }

    public function carregar(string $copia): void
    {
        $this->chamadas[] = 'carregar';

        if ($this->falhaAoCarregar) {
            throw new RuntimeException('ERROR 1064: sintaxe errada perto de INSERT');
        }
    }

    public function contar(): array
    {
        $this->chamadas[] = 'contar';

        return $this->linhas;
    }

    public function apagar(): void
    {
        $this->chamadas[] = 'apagar';

        if ($this->falhaAoApagar) {
            throw new RuntimeException('não consegui apagar');
        }
    }
}

beforeEach(function () {
    $this->pasta = realpath(sys_get_temp_dir()).'/oficina-conferir-'.getmypid();
    File::deleteDirectory($this->pasta);
    File::ensureDirectoryExists($this->pasta.'/backups');
    app()->useStoragePath($this->pasta);
});

afterEach(fn () => File::deleteDirectory($this->pasta));

/** Uma cópia com recibo, como o oficina:backup deixaria. */
function umaCopia(string $nome = 'oficina-2026-12-07-020000.sql.gz', array $faixas = ['users' => ['min' => 5, 'max' => 6], 'ordens_servico' => ['min' => 10, 'max' => 10]]): string
{
    $arquivo = test()->pasta.'/backups/'.$nome;
    file_put_contents($arquivo, gzencode("-- dump\n"));
    file_put_contents(Manifesto::caminho($arquivo), json_encode([
        'gerado_em' => now()->toIso8601String(),
        'sha256' => hash_file('sha256', $arquivo),
        'bytes' => filesize($arquivo),
        'tabelas' => $faixas,
    ]));

    return $arquivo;
}

function conferirCom(BancoDeBrincadeira $banco, string $copia): array
{
    return (new Conferidor($banco))->conferir($copia);
}

describe('o conferidor', function () {
    it('aprova a cópia que restaura e bate com o recibo', function () {
        $banco = new BancoDeBrincadeira(['users' => 5, 'ordens_servico' => 10]);

        expect(conferirCom($banco, umaCopia()))->toBe([])
            ->and($banco->chamadas)->toBe(['criar', 'carregar', 'contar', 'apagar']);
    });

    it('aceita as pontas da faixa, e só elas', function () {
        $copia = umaCopia();

        expect(conferirCom(new BancoDeBrincadeira(['users' => 5, 'ordens_servico' => 10]), $copia))->toBe([])
            ->and(conferirCom(new BancoDeBrincadeira(['users' => 6, 'ordens_servico' => 10]), $copia))->toBe([])
            ->and(conferirCom(new BancoDeBrincadeira(['users' => 4, 'ordens_servico' => 10]), $copia))->toHaveCount(1)
            ->and(conferirCom(new BancoDeBrincadeira(['users' => 7, 'ordens_servico' => 10]), $copia))->toHaveCount(1);
    });

    it('diz qual tabela veio com linhas a menos, e quantas', function () {
        $problemas = conferirCom(new BancoDeBrincadeira(['users' => 5, 'ordens_servico' => 3]), umaCopia());

        expect($problemas)->toBe(['Tabela ordens_servico: 3 linhas (esperado entre 10 e 10).']);
    });

    it('acusa a tabela que não veio', function () {
        $problemas = conferirCom(new BancoDeBrincadeira(['users' => 5]), umaCopia());

        expect($problemas)->toBe(['Falta a tabela ordens_servico.']);
    });

    it('lista todos os problemas, não só o primeiro', function () {
        expect(conferirCom(new BancoDeBrincadeira(['users' => 0, 'ordens_servico' => 0]), umaCopia()))->toHaveCount(2);
    });

    it('tabelas a mais no banco restaurado não são problema', function () {
        expect(conferirCom(new BancoDeBrincadeira(['users' => 5, 'ordens_servico' => 10, 'extra' => 99]), umaCopia()))->toBe([]);
    });

    it('cópia que não existe', function () {
        $banco = new BancoDeBrincadeira;

        expect(conferirCom($banco, $this->pasta.'/backups/nao-existe.sql.gz'))->toBe(['A cópia não existe.'])
            ->and($banco->chamadas)->toBe([]);
    });

    it('cópia sem recibo não é conferida', function () {
        $copia = umaCopia();
        unlink(Manifesto::caminho($copia));
        $banco = new BancoDeBrincadeira;

        expect(conferirCom($banco, $copia)[0])->toContain('Falta o manifesto')->and($banco->chamadas)->toBe([]);
    });

    it('arquivo mexido depois de criado: a assinatura não confere e nada é restaurado', function () {
        $copia = umaCopia();
        file_put_contents($copia, 'outra coisa');
        $banco = new BancoDeBrincadeira(['users' => 5, 'ordens_servico' => 10]);

        expect(conferirCom($banco, $copia)[0])->toContain('a assinatura não confere')->and($banco->chamadas)->toBe([]);
    });

    it('arquivo cortado ao meio também não confere', function () {
        $copia = umaCopia();
        file_put_contents($copia, substr(file_get_contents($copia), 0, 5));

        expect(conferirCom(new BancoDeBrincadeira, $copia)[0])->toContain('a assinatura não confere');
    });

    it('NUNCA toca no banco do sistema: se o nome for o mesmo, recusa antes de apagar qualquer coisa', function () {
        $real = config('database.connections.'.config('database.default').'.database');
        $banco = new BancoDeBrincadeira(['users' => 5, 'ordens_servico' => 10], nome: $real);

        expect(conferirCom($banco, umaCopia())[0])->toContain('mesmo banco do sistema')
            ->and($banco->chamadas)->toBe([]);
    });

    it('se a restauração falha, diz o motivo e ainda apaga o banco descartável', function () {
        $banco = new BancoDeBrincadeira(falhaAoCarregar: true);

        $problemas = conferirCom($banco, umaCopia());

        expect($problemas[0])->toContain('Não foi possível restaurar')->toContain('sintaxe errada')
            ->and($banco->chamadas)->toBe(['criar', 'carregar', 'apagar']);
    });

    it('se apagar o descartável falhar, o resultado da conferência não se perde', function () {
        $banco = new BancoDeBrincadeira(['users' => 5, 'ordens_servico' => 10], falhaAoApagar: true);

        expect(conferirCom($banco, umaCopia()))->toBe([]);
    });
});

describe('o comando oficina:backup-conferir', function () {
    it('confere a cópia mais recente quando nenhuma é indicada', function () {
        Notification::fake();
        umaCopia('oficina-2026-12-01-020000.sql.gz', ['users' => ['min' => 99, 'max' => 99]]);
        umaCopia('oficina-2026-12-07-020000.sql.gz', ['users' => ['min' => 5, 'max' => 5]]);
        $this->app->instance(BancoDeConferencia::class, new BancoDeBrincadeira(['users' => 5]));

        $this->artisan('oficina:backup-conferir')->expectsOutputToContain('oficina-2026-12-07-020000.sql.gz')->assertSuccessful();
    });

    it('confere a cópia indicada', function () {
        $velha = umaCopia('oficina-2026-12-01-020000.sql.gz', ['users' => ['min' => 1, 'max' => 1]]);
        umaCopia('oficina-2026-12-07-020000.sql.gz', ['users' => ['min' => 99, 'max' => 99]]);
        $this->app->instance(BancoDeConferencia::class, new BancoDeBrincadeira(['users' => 1]));

        $this->artisan('oficina:backup-conferir', ['arquivo' => $velha])->assertSuccessful();
    });

    it('quando a cópia não serve, falha, mostra o problema e avisa os administradores', function () {
        Notification::fake();
        $admin = usuarioCom(CodigoPerfil::Admin);
        umaCopia();
        $this->app->instance(BancoDeConferencia::class, new BancoDeBrincadeira(['users' => 1, 'ordens_servico' => 10]));

        $this->artisan('oficina:backup-conferir')->expectsOutputToContain('Tabela users: 1 linhas')->assertFailed();

        Notification::assertSentTo($admin, BackupFalhou::class, fn ($n) => str_contains($n->etapa, 'conferir a cópia oficina-2026-12-07-020000.sql.gz') && str_contains($n->motivo, 'Tabela users'));
    });

    it('sem nenhuma cópia, isso também é uma falha que se avisa', function () {
        Notification::fake();
        $admin = usuarioCom(CodigoPerfil::Admin);
        $this->app->instance(BancoDeConferencia::class, new BancoDeBrincadeira);

        $this->artisan('oficina:backup-conferir')->expectsOutputToContain('Não há nenhuma cópia')->assertFailed();

        Notification::assertSentTo($admin, BackupFalhou::class);
    });

    it('conferência que passa não incomoda ninguém', function () {
        Notification::fake();
        usuarioCom(CodigoPerfil::Admin);
        umaCopia();
        $this->app->instance(BancoDeConferencia::class, new BancoDeBrincadeira(['users' => 5, 'ordens_servico' => 10]));

        $this->artisan('oficina:backup-conferir')->assertSuccessful();

        Notification::assertNothingSent();
    });

    it('está agendada toda semana, aos domingos de madrugada, sem rodar duas vezes ao mesmo tempo', function () {
        $evento = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command, 'oficina:backup-conferir'));

        expect($evento)->not->toBeNull()
            ->and($evento->expression)->toBe('30 3 * * 0')
            ->and($evento->withoutOverlapping)->toBeTrue();
    });
});

describe('o banco de conferência de verdade', function () {
    it('só aceita nome seguro, porque ele vai para um DROP DATABASE', function () {
        foreach (['x; drop database oficina_os', 'a`b', '', 'com espaço', 'a-b'] as $nome) {
            config(['oficina.backup.banco_de_conferencia' => $nome]);

            expect(fn () => app(BancoDeConferencia::class)->nome())->toThrow(RuntimeException::class);
        }

        config(['oficina.backup.banco_de_conferencia' => 'oficina_conferencia_2']);
        expect(app(BancoDeConferencia::class)->nome())->toBe('oficina_conferencia_2');
    });

    it('o padrão da configuração não é o banco do sistema', function () {
        expect(config('oficina.backup.banco_de_conferencia'))->not->toBe('oficina_os')->not->toBe(config('database.connections.mysql.database'));
    });
});
