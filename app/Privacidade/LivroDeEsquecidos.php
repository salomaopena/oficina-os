<?php

namespace App\Privacidade;

use Illuminate\Support\Facades\File;

/**
 * O livro de quem pediu para ser esquecido. Mora num ARQUIVO, fora do banco de propósito:
 * se o banco for restaurado de uma cópia antiga, o livro continua sabendo quem já foi anonimizado.
 * Guarda só o número do cliente e a data: nada que identifique ninguém.
 */
class LivroDeEsquecidos
{
    public function arquivo(): string
    {
        return config('oficina.livro_de_esquecidos');
    }

    public function anotar(int $clienteId): void
    {
        File::ensureDirectoryExists(dirname($this->arquivo()), 0750);

        // LOCK_EX: duas anonimizações ao mesmo tempo não misturam as linhas.
        file_put_contents($this->arquivo(), json_encode(['cliente_id' => $clienteId, 'em' => now()->toIso8601String()])."\n", FILE_APPEND | LOCK_EX);
    }

    /** @return list<int> */
    public function clientes(): array
    {
        if (! is_file($this->arquivo())) {
            return [];
        }

        return collect(file($this->arquivo(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))
            ->map(fn (string $linha) => json_decode($linha, true)['cliente_id'] ?? null)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
