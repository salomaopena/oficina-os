<?php

namespace App\Console\Commands;

use App\Enums\TipoServico;
use App\Models\Servico;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('oficina:conferir-estoque')]
#[Description('Confere se o estoque de cada peça bate com a soma do livro de movimentações')]
class ConferirEstoque extends Command
{
    public function handle(): int
    {
        $divergentes = Servico::withTrashed()
            ->where('tipo', TipoServico::Peca)
            ->withSum('movimentacoes', 'quantidade')
            ->get()
            // Sem nenhuma linha, a soma é null: zero.
            ->filter(fn (Servico $peca) => (int) $peca->estoque !== (int) $peca->movimentacoes_sum_quantidade);

        if ($divergentes->isEmpty()) {
            $this->components->info('Estoque conferido: todas as peças batem com o livro.');

            return self::SUCCESS;
        }

        $this->table(
            ['Peça', 'Estoque', 'Soma do livro'],
            $divergentes->map(fn (Servico $p) => [$p->nome, $p->estoque, (int) $p->movimentacoes_sum_quantidade]),
        );
        $this->components->error("{$divergentes->count()} peça(s) não batem com o livro.");

        return self::FAILURE;
    }
}
