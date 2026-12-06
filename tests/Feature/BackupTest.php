<?php

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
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

    $copias = File::glob($this->pasta.'/backups/*');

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
