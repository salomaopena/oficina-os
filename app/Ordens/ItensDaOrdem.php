<?php

namespace App\Ordens;

use App\Enums\TipoServico;
use App\Estoque\Estoque;
use App\Exceptions\RegraDaOficina;
use App\Models\ItemOs;
use App\Models\OrdemServico;
use App\Models\Servico;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Lançar e remover itens mexe em três tabelas (itens, estoque e total).
 * Ou tudo acontece, ou nada acontece.
 */
class ItensDaOrdem
{
    public function __construct(private Estoque $estoque) {}

    public function adicionar(OrdemServico $ordem, int $servicoId, int $quantidade, ?int $mecanicoId = null, ?User $quem = null): ItemOs
    {
        return DB::transaction(function () use ($ordem, $servicoId, $quantidade, $mecanicoId, $quem) {
            $ordem = $this->travarOrdemAberta($ordem);

            // lockForUpdate: quem chegar depois ESPERA, e lê o estoque já atualizado.
            $servico = Servico::lockForUpdate()->findOrFail($servicoId);

            // O Estoque confere se há peças, desconta e anota no livro.
            if ($servico->tipo === TipoServico::Peca) {
                $this->estoque->baixar($servico, $quantidade, $ordem, $quem);
            }

            // Só mão de obra tem executor. Sem escolha, é o responsável da ordem.
            $executor = $servico->tipo === TipoServico::Servico ? ($mecanicoId ?? $ordem->mecanico_id) : null;

            // Mesmo item, mesmo preço e mesmo executor? Somamos a quantidade em vez de repetir a linha.
            $item = $ordem->itens()->firstOrNew([
                'servico_id' => $servico->id,
                'mecanico_id' => $executor,
                // O preço vem do catálogo (nunca do formulário) e fica congelado no item.
                'preco_unitario' => $servico->preco,
            ]);

            $item->quantidade = ($item->exists ? $item->quantidade : 0) + $quantidade;
            $item->save();

            return $item;
        }, attempts: 3); // se o banco acusar um "deadlock", tenta de novo
    }

    public function remover(OrdemServico $ordem, ItemOs $item, ?User $quem = null): void
    {
        DB::transaction(function () use ($ordem, $item, $quem) {
            $ordem = $this->travarOrdemAberta($ordem);

            // Relemos o item: se outra pessoa já o removeu, não devolvemos o estoque duas vezes.
            $item = $ordem->itens()->lockForUpdate()->findOrFail($item->id);

            // Não dá para baixar o total abaixo do que o cliente já pagou.
            if (round((float) $ordem->total - (float) $item->subtotal, 2) < $ordem->totalPago()) {
                throw new RegraDaOficina('A ordem já recebeu pagamento maior que o novo total. Estorne um pagamento antes de remover este item.');
            }

            $this->devolverAoEstoque($item, $ordem, $quem);

            $item->delete();
        }, attempts: 3);
    }

    /** Peça que não vai mais ser usada volta para a prateleira. */
    public function devolverAoEstoque(ItemOs $item, OrdemServico $ordem, ?User $quem = null): void
    {
        // withTrashed: a peça pode ter sido excluída do catálogo depois do lançamento.
        $servico = Servico::withTrashed()->findOrFail($item->servico_id);

        if ($servico->tipo === TipoServico::Peca) {
            $this->estoque->devolver($servico, $item->quantidade, $ordem, $quem);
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
