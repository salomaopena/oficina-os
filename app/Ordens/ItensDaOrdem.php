<?php

namespace App\Ordens;

use App\Enums\TipoServico;
use App\Exceptions\RegraDaOficina;
use App\Models\ItemOs;
use App\Models\OrdemServico;
use App\Models\Servico;
use Illuminate\Support\Facades\DB;

/**
 * Lançar e remover itens mexe em três tabelas (itens, estoque e total).
 * Ou tudo acontece, ou nada acontece.
 */
class ItensDaOrdem
{
    public function adicionar(OrdemServico $ordem, int $servicoId, int $quantidade): ItemOs
    {
        return DB::transaction(function () use ($ordem, $servicoId, $quantidade) {
            $ordem = $this->travarOrdemAberta($ordem);

            // lockForUpdate: quem chegar depois ESPERA, e lê o estoque já atualizado.
            $servico = Servico::lockForUpdate()->findOrFail($servicoId);

            if ($servico->tipo === TipoServico::Peca) {
                if ($servico->estoque < $quantidade) {
                    throw new RegraDaOficina("Estoque insuficiente de {$servico->nome}: restam {$servico->estoque}.");
                }

                $servico->decrement('estoque', $quantidade);
            }

            // Mesmo item pelo mesmo preço? Somamos a quantidade em vez de repetir a linha.
            $item = $ordem->itens()->firstOrNew([
                'servico_id' => $servico->id,
                // O preço vem do catálogo (nunca do formulário) e fica congelado no item.
                'preco_unitario' => $servico->preco,
            ]);

            $item->quantidade = ($item->exists ? $item->quantidade : 0) + $quantidade;
            $item->save();

            return $item;
        }, attempts: 3); // se o banco acusar um "deadlock", tenta de novo
    }

    public function remover(OrdemServico $ordem, ItemOs $item): void
    {
        DB::transaction(function () use ($ordem, $item) {
            $ordem = $this->travarOrdemAberta($ordem);

            // Relemos o item: se outra pessoa já o removeu, não devolvemos o estoque duas vezes.
            $item = $ordem->itens()->lockForUpdate()->findOrFail($item->id);

            $this->devolverAoEstoque($item);

            $item->delete();
        }, attempts: 3);
    }

    /** Peça que não vai mais ser usada volta para a prateleira. */
    public function devolverAoEstoque(ItemOs $item): void
    {
        // withTrashed: a peça pode ter sido excluída do catálogo depois do lançamento.
        $servico = Servico::withTrashed()->lockForUpdate()->findOrFail($item->servico_id);

        if ($servico->tipo === TipoServico::Peca) {
            $servico->increment('estoque', $item->quantidade);
        }
    }

    private function travarOrdemAberta(OrdemServico $ordem): OrdemServico
    {
        $atual = OrdemServico::lockForUpdate()->findOrFail($ordem->id);

        // A Policy já conferiu, mas o status pode ter mudado um instante atrás.
        if (! $atual->status->estaAberta()) {
            throw new RegraDaOficina('Esta ordem já foi encerrada.');
        }

        return $atual;
    }
}
