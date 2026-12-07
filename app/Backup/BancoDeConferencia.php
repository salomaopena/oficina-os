<?php

namespace App\Backup;

/**
 * Um banco de MENTIRA, descartável, onde a cópia é restaurada só para ver se funciona.
 * É uma interface para o teste poder trocar o MariaDB de verdade por um de brincadeira.
 */
interface BancoDeConferencia
{
    public function nome(): string;

    /** Um banco vazio, no lugar de qualquer um que sobrou de uma conferência anterior. */
    public function criar(): void;

    public function carregar(string $copia): void;

    /** @return array<string, int> as linhas de cada tabela do banco restaurado */
    public function contar(): array;

    public function apagar(): void;
}
