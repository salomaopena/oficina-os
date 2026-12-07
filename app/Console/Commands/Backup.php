<?php

namespace App\Console\Commands;

use App\Backup\Aviso;
use App\Backup\Manifesto;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/** Uma cópia comprimida do banco por dia, e as antigas apagadas. */
#[Signature('oficina:backup {--dias=14 : quantos dias de cópias guardar}')]
#[Description('Copia o banco de dados para storage/backups e apaga as cópias antigas')]
class Backup extends Command
{
    public function handle(): int
    {
        $conexao = config('database.default');

        if (! in_array(config("database.connections.{$conexao}.driver"), ['mysql', 'mariadb'], true)) {
            $this->components->error('Este comando copia bancos MySQL/MariaDB.');

            return self::FAILURE;
        }

        $pasta = storage_path('backups');
        File::ensureDirectoryExists($pasta, 0750);

        $sql = $pasta.'/oficina-'.now()->format('Y-m-d-His').'.sql';
        $banco = config("database.connections.{$conexao}");

        // A senha vai por variável de ambiente: num argumento, apareceria na lista de processos.
        // A estrutura de todas as tabelas vai; os DADOS de sessões, filas e tokens não (--ignore-table-data é do MariaDB).
        $semDados = array_map(fn (string $tabela) => "--ignore-table-data={$banco['database']}.{$tabela}", Manifesto::SEM_DADOS);

        $antes = Manifesto::contar();

        $resultado = Process::env(['MYSQL_PWD' => (string) $banco['password']])->run([
            'mysqldump',
            '--host='.$banco['host'],
            '--port='.$banco['port'],
            '--user='.$banco['username'],
            '--single-transaction',
            '--routines',
            ...$semDados,
            '--result-file='.$sql,
            $banco['database'],
        ]);

        if ($resultado->failed() || ! is_file($sql)) {
            File::delete($sql);
            $motivo = 'O mysqldump falhou: '.trim($resultado->errorOutput());
            $this->components->error($motivo);
            Aviso::falha('copiar o banco', $motivo);

            return self::FAILURE;
        }

        $depois = Manifesto::contar();

        $this->comprimir($sql);
        Manifesto::gravar($sql.'.gz', $antes, $depois);
        $this->components->info('Cópia criada: '.basename($sql).'.gz');

        $this->components->info($this->apagarAntigas($pasta, (int) $this->option('dias')).' cópia(s) antiga(s) apagada(s).');

        return self::SUCCESS;
    }

    private function comprimir(string $sql): void
    {
        $origem = fopen($sql, 'rb');
        $destino = gzopen($sql.'.gz', 'wb9');

        while (! feof($origem)) {
            gzwrite($destino, fread($origem, 1 << 20));
        }

        fclose($origem);
        gzclose($destino);
        // O arquivo sem compressão tem os dados todos: não pode ficar para trás.
        File::delete($sql);
    }

    private function apagarAntigas(string $pasta, int $dias): int
    {
        $limite = now()->subDays($dias)->getTimestamp();
        $apagadas = 0;

        foreach (File::glob($pasta.'/oficina-*.sql.gz') as $arquivo) {
            if (filemtime($arquivo) < $limite) {
                File::delete([$arquivo, Manifesto::caminho($arquivo)]);
                $apagadas++;
            }
        }

        return $apagadas;
    }
}
