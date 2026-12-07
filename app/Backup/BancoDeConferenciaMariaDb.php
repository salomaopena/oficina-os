<?php

namespace App\Backup;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class BancoDeConferenciaMariaDb implements BancoDeConferencia
{
    private const CONEXAO = 'conferencia';

    public function nome(): string
    {
        $nome = (string) config('oficina.backup.banco_de_conferencia');

        // O nome vai para um DROP DATABASE: só letras, números e sublinhado.
        if (! preg_match('/^[A-Za-z0-9_]+$/', $nome)) {
            throw new RuntimeException('Nome inválido para o banco de conferência.');
        }

        return $nome;
    }

    public function criar(): void
    {
        $this->executar("DROP DATABASE IF EXISTS `{$this->nome()}`; CREATE DATABASE `{$this->nome()}` CHARACTER SET utf8mb4");
    }

    public function carregar(string $copia): void
    {
        $banco = $this->real();

        // A cópia é descompactada em fluxo, sem carregar o arquivo inteiro na memória.
        $resultado = Process::env(['MYSQL_PWD' => (string) $banco['password']])
            ->timeout(900)
            ->input(fopen('compress.zlib://'.$copia, 'rb'))
            ->run(['mysql', ...$this->conexao(), $this->nome()]);

        if ($resultado->failed()) {
            throw new RuntimeException(trim($resultado->errorOutput()));
        }
    }

    public function contar(): array
    {
        config(['database.connections.'.self::CONEXAO => [...$this->real(), 'database' => $this->nome()]]);
        DB::purge(self::CONEXAO);

        return Manifesto::contar(self::CONEXAO);
    }

    public function apagar(): void
    {
        DB::purge(self::CONEXAO);
        $this->executar("DROP DATABASE IF EXISTS `{$this->nome()}`");
    }

    private function executar(string $sql): void
    {
        $resultado = Process::env(['MYSQL_PWD' => (string) $this->real()['password']])
            ->run(['mysql', ...$this->conexao(), '-e', $sql]);

        if ($resultado->failed()) {
            throw new RuntimeException(trim($resultado->errorOutput()));
        }
    }

    /** @return list<string> a senha vai por variável de ambiente, nunca aqui */
    private function conexao(): array
    {
        $banco = $this->real();

        return ['--host='.$banco['host'], '--port='.$banco['port'], '--user='.$banco['username']];
    }

    private function real(): array
    {
        return config('database.connections.'.config('database.default'));
    }
}
