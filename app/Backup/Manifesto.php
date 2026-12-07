<?php

namespace App\Backup;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * O "recibo" de uma cópia: a assinatura do arquivo (para saber se foi mexido ou cortado)
 * e uma FAIXA de linhas por tabela (para saber, depois de restaurar, se veio tudo).
 * Fica ao lado da cópia, num arquivo .json.
 */
class Manifesto
{
    /** Dados que mudam a todo instante ou não devem ir para uma cópia: sessões, filas, tokens. */
    public const SEM_DADOS = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    /** @return array<string, int> quantas linhas há em cada tabela que importa, agora */
    public static function contar(?string $conexao = null): array
    {
        $ligacao = DB::connection($conexao);

        // No MySQL/MariaDB, listar sem dizer o banco traz as tabelas de TODOS os bancos do servidor.
        $banco = in_array($ligacao->getDriverName(), ['mysql', 'mariadb'], true) ? $ligacao->getDatabaseName() : null;

        return collect(Schema::connection($conexao)->getTableListing($banco, schemaQualified: false))
            ->reject(fn (string $tabela) => in_array($tabela, self::SEM_DADOS, true) || $tabela === 'migrations')
            ->mapWithKeys(fn (string $tabela) => [$tabela => $ligacao->table($tabela)->count()])
            ->all();
    }

    /** @param array<string, int> $antes @param array<string, int> $depois */
    public static function gravar(string $copia, array $antes, array $depois): void
    {
        $faixas = [];

        // Lemos antes e depois de copiar: o banco continua vivo, e a cópia é de um instante no meio.
        foreach ($antes as $tabela => $n) {
            $faixas[$tabela] = ['min' => min($n, $depois[$tabela] ?? $n), 'max' => max($n, $depois[$tabela] ?? $n)];
        }

        file_put_contents(self::caminho($copia), json_encode([
            'gerado_em' => now()->toIso8601String(),
            'sha256' => hash_file('sha256', $copia),
            'bytes' => filesize($copia),
            'tabelas' => $faixas,
        ], JSON_PRETTY_PRINT));
    }

    /** @return array{gerado_em: string, sha256: string, bytes: int, tabelas: array<string, array{min: int, max: int}>}|null */
    public static function ler(string $copia): ?array
    {
        $arquivo = self::caminho($copia);

        return is_file($arquivo) ? json_decode(file_get_contents($arquivo), true) : null;
    }

    public static function caminho(string $copia): string
    {
        return $copia.'.json';
    }
}
