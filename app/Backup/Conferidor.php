<?php

namespace App\Backup;

use Throwable;

/**
 * "Cópia que nunca foi restaurada não é backup, é esperança."
 * Confere a assinatura do arquivo, restaura num banco descartável e compara as linhas com o manifesto.
 */
class Conferidor
{
    public function __construct(private BancoDeConferencia $banco) {}

    /** @return list<string> o que está errado; vazio = a cópia serve */
    public function conferir(string $copia): array
    {
        if (! is_file($copia)) {
            return ['A cópia não existe.'];
        }

        $manifesto = Manifesto::ler($copia);

        if ($manifesto === null) {
            return ['Falta o manifesto (.json) ao lado da cópia: não há como saber o que ela devia ter.'];
        }

        if (hash_file('sha256', $copia) !== $manifesto['sha256']) {
            return ['O arquivo mudou desde que foi criado, ou está cortado: a assinatura não confere.'];
        }

        // A trava mais importante: o DROP DATABASE da conferência nunca pode apontar para o banco de verdade.
        $real = config('database.connections.'.config('database.default').'.database');

        if ($this->banco->nome() === $real) {
            return ['O banco de conferência é o mesmo banco do sistema. Mude OFICINA_BACKUP_BANCO_DE_CONFERENCIA.'];
        }

        try {
            $this->banco->criar();
            $this->banco->carregar($copia);
            $restaurado = $this->banco->contar();
        } catch (Throwable $e) {
            return ['Não foi possível restaurar a cópia: '.$e->getMessage()];
        } finally {
            // Aconteça o que acontecer, o banco descartável não fica para trás.
            try {
                $this->banco->apagar();
            } catch (Throwable) {
            }
        }

        $problemas = [];

        foreach ($manifesto['tabelas'] as $tabela => $faixa) {
            if (! array_key_exists($tabela, $restaurado)) {
                $problemas[] = "Falta a tabela {$tabela}.";
            } elseif ($restaurado[$tabela] < $faixa['min'] || $restaurado[$tabela] > $faixa['max']) {
                $problemas[] = "Tabela {$tabela}: {$restaurado[$tabela]} linhas (esperado entre {$faixa['min']} e {$faixa['max']}).";
            }
        }

        return $problemas;
    }
}
