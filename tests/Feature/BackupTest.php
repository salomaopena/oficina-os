<?php

use App\Enums\CodigoPerfil;
use App\Notifications\BackupFalhou;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    // Uma pasta storage de mentira: o teste nunca toca nas cópias de verdade.
    $this->pasta = realpath(sys_get_temp_dir()).'/oficina-storage-'.getmypid();
    File::deleteDirectory($this->pasta);
    File::ensureDirectoryExists($this->pasta);
    app()->useStoragePath($this->pasta);

    // Os testes usam SQLite; o comando só aceita MySQL/MariaDB. Só mudamos o que a configuração "diz":
    // o mysqldump é de mentira e a conexão já aberta não é tocada.
    $this->banco = 'database.connections.'.config('database.default');
    config(["{$this->banco}.driver" => 'mariadb', "{$this->banco}.host" => '127.0.0.1', "{$this->banco}.port" => 3306, "{$this->banco}.username" => 'oficina', "{$this->banco}.password" => '']);
});

afterEach(fn () => File::deleteDirectory($this->pasta));

/** Finge o mysqldump: grava um SQL no lugar pedido, como o programa de verdade faria. */
function fingirMysqldump(int $codigo = 0): void
{
    Process::fake(function (PendingProcess $processo) use ($codigo) {
        $comando = $processo->command;

        foreach ($comando as $parte) {
            if (str_starts_with($parte, '--result-file=') && $codigo === 0) {
                file_put_contents(substr($parte, 14), "-- dump\nINSERT INTO t VALUES (1);\n");
            }
        }

        return Process::result(errorOutput: $codigo ? 'Access denied' : '', exitCode: $codigo);
    });
}

it('cria uma cópia comprimida e não deixa o SQL aberto para trás', function () {
    fingirMysqldump();

    $this->artisan('oficina:backup')->assertSuccessful();

    $copias = File::glob($this->pasta.'/backups/*.sql.gz');

    expect($copias)->toHaveCount(1)
        ->and($copias[0])->toEndWith('.sql.gz')
        ->and(gzdecode(file_get_contents($copias[0])))->toContain('INSERT INTO t');
});

it('manda a senha do banco por variável de ambiente, nunca como argumento', function () {
    config(["{$this->banco}.password" => 'segredo-do-banco']);
    fingirMysqldump();

    $this->artisan('oficina:backup')->assertSuccessful();

    Process::assertRan(fn (PendingProcess $p) => ($p->environment['MYSQL_PWD'] ?? null) === 'segredo-do-banco'
        && ! str_contains(implode(' ', $p->command), 'segredo-do-banco'));
});

it('apaga só as cópias mais velhas que o prazo', function () {
    File::ensureDirectoryExists($this->pasta.'/backups');
    $velha = $this->pasta.'/backups/oficina-2020-01-01-020000.sql.gz';
    $nova = $this->pasta.'/backups/oficina-2099-01-01-020000.sql.gz';
    file_put_contents($velha, 'x');
    file_put_contents($nova, 'x');
    touch($velha, now()->subDays(30)->getTimestamp());
    fingirMysqldump();

    $this->artisan('oficina:backup --dias=14')->assertSuccessful();

    expect(is_file($velha))->toBeFalse()
        ->and(is_file($nova))->toBeTrue();
});

it('avisa e não deixa lixo quando o mysqldump falha', function () {
    fingirMysqldump(codigo: 2);

    $this->artisan('oficina:backup')->expectsOutputToContain('Access denied')->assertFailed();

    expect(File::glob($this->pasta.'/backups/*'))->toBeEmpty();
});

it('está agendado para rodar todo dia', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('oficina:backup')->assertSuccessful();
});

it('recusa bancos que não são MySQL', function () {
    config(["{$this->banco}.driver" => 'sqlite']);
    Process::fake();

    $this->artisan('oficina:backup')->expectsOutputToContain('MySQL')->assertFailed();

    Process::assertNothingRan();
});

describe('o recibo da cópia (manifesto)', function () {
    it('grava a assinatura do arquivo e a faixa de linhas de cada tabela', function () {
        usuarioCom(CodigoPerfil::Admin);
        fingirMysqldump();

        $this->artisan('oficina:backup')->assertSuccessful();

        $copia = File::glob($this->pasta.'/backups/*.sql.gz')[0];
        $manifesto = json_decode(file_get_contents($copia.'.json'), true);

        expect($manifesto['sha256'])->toBe(hash_file('sha256', $copia))
            ->and($manifesto['bytes'])->toBe(filesize($copia))
            ->and($manifesto['tabelas']['users'])->toBe(['min' => 1, 'max' => 1])
            ->and($manifesto['tabelas'])->toHaveKey('ordens_servico');
    });

    it('a faixa cobre o que mudou enquanto a cópia era feita', function () {
        usuarioCom(CodigoPerfil::Admin);

        // Durante o mysqldump, alguém cria outra conta: o banco continua vivo.
        Process::fake(function (PendingProcess $processo) {
            foreach ($processo->command as $parte) {
                if (str_starts_with($parte, '--result-file=')) {
                    file_put_contents(substr($parte, 14), "-- dump\n");
                }
            }
            usuarioCom(CodigoPerfil::Atendente);

            return Process::result();
        });

        $this->artisan('oficina:backup')->assertSuccessful();

        $manifesto = json_decode(file_get_contents(File::glob($this->pasta.'/backups/*.sql.gz.json')[0]), true);

        expect($manifesto['tabelas']['users'])->toBe(['min' => 1, 'max' => 2]);
    });

    it('não leva sessões, filas nem tokens de senha, só a estrutura delas', function () {
        fingirMysqldump();
        $banco = config("{$this->banco}.database");

        $this->artisan('oficina:backup')->assertSuccessful();

        Process::assertRan(function (PendingProcess $p) use ($banco) {
            $comando = implode(' ', $p->command);

            return str_contains($comando, "--ignore-table-data={$banco}.sessions")
                && str_contains($comando, "--ignore-table-data={$banco}.password_reset_tokens")
                && str_contains($comando, "--ignore-table-data={$banco}.jobs")
                && ! str_contains($comando, '--ignore-table=');
        });
    });

    it('as tabelas sem dados também ficam fora do manifesto', function () {
        fingirMysqldump();

        $this->artisan('oficina:backup')->assertSuccessful();

        $tabelas = json_decode(file_get_contents(File::glob($this->pasta.'/backups/*.sql.gz.json')[0]), true)['tabelas'];

        expect($tabelas)->not->toHaveKeys(['sessions', 'cache', 'jobs', 'password_reset_tokens', 'migrations']);
    });

    it('apagar uma cópia antiga apaga também o recibo dela', function () {
        File::ensureDirectoryExists($this->pasta.'/backups');
        $velha = $this->pasta.'/backups/oficina-2020-01-01-020000.sql.gz';
        file_put_contents($velha, 'x');
        file_put_contents($velha.'.json', '{}');
        touch($velha, now()->subDays(30)->getTimestamp());
        fingirMysqldump();

        $this->artisan('oficina:backup --dias=14')->assertSuccessful();

        expect(is_file($velha.'.json'))->toBeFalse();
    });
});

describe('quando o backup falha', function () {
    it('avisa os administradores ativos, e só eles', function () {
        Notification::fake();
        $admin = usuarioCom(CodigoPerfil::Admin);
        $inativo = usuarioCom(CodigoPerfil::Admin);
        $inativo->forceFill(['ativo' => false])->save();
        $atendente = usuarioCom(CodigoPerfil::Atendente);
        fingirMysqldump(codigo: 2);

        $this->artisan('oficina:backup')->assertFailed();

        Notification::assertSentTo($admin, BackupFalhou::class, fn ($n) => $n->etapa === 'copiar o banco' && str_contains($n->motivo, 'Access denied'));
        Notification::assertNotSentTo([$inativo, $atendente], BackupFalhou::class);
    });

    it('o aviso não depende da fila e não leva a senha do banco', function () {
        config(["{$this->banco}.password" => 'segredo-do-banco']);
        Notification::fake();
        $admin = usuarioCom(CodigoPerfil::Admin);
        fingirMysqldump(codigo: 2);

        $this->artisan('oficina:backup')->assertFailed();

        Notification::assertSentTo($admin, BackupFalhou::class, function (BackupFalhou $n) use ($admin) {
            $mail = $n->toMail($admin);

            return ! $n instanceof ShouldQueue && ! str_contains(implode(' ', [...$mail->introLines, $mail->subject]), 'segredo-do-banco');
        });
    });

    it('a falha também fica no log, para quem não lê e-mail', function () {
        Log::spy();
        fingirMysqldump(codigo: 2);

        $this->artisan('oficina:backup')->assertFailed();

        Log::shouldHaveReceived('error')->withArgs(fn ($m) => str_contains($m, 'Backup falhou (copiar o banco)'))->once();
    });

    it('quando dá certo, não incomoda ninguém', function () {
        Notification::fake();
        usuarioCom(CodigoPerfil::Admin);
        fingirMysqldump();

        $this->artisan('oficina:backup')->assertSuccessful();

        Notification::assertNothingSent();
    });
});
