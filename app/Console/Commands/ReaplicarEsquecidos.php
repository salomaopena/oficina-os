<?php

namespace App\Console\Commands;

use App\Exceptions\RegraDaOficina;
use App\Models\Cliente;
use App\Privacidade\DadosDoTitular;
use App\Privacidade\LivroDeEsquecidos;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Depois de restaurar uma cópia antiga: quem já tinha sido esquecido não pode voltar. */
#[Signature('oficina:reaplicar-esquecidos')]
#[Description('Anonimiza de novo quem consta no livro de esquecidos e voltou numa cópia restaurada')]
class ReaplicarEsquecidos extends Command
{
    public function handle(LivroDeEsquecidos $livro, DadosDoTitular $dados): int
    {
        $refeitos = 0;
        $pendentes = [];

        foreach ($livro->clientes() as $id) {
            $cliente = Cliente::withTrashed()->find($id);

            // Nesta cópia a pessoa nem existia: não há o que esquecer.
            if ($cliente === null || $cliente->user->anonimizado_em !== null) {
                continue;
            }

            try {
                $dados->anonimizar($cliente);
                $refeitos++;
            } catch (RegraDaOficina $e) {
                $pendentes[$id] = $e->getMessage();
            }
        }

        $this->components->info("{$refeitos} cliente(s) anonimizado(s) de novo.");

        foreach ($pendentes as $id => $motivo) {
            $this->components->error("Cliente {$id} continua com os dados: {$motivo}");
        }

        return $pendentes === [] ? self::SUCCESS : self::FAILURE;
    }
}
