<?php

namespace App\Estoque;

use App\Enums\TipoMovimentacao;
use App\Enums\TipoServico;
use App\Exceptions\RegraDaOficina;
use App\Models\MovimentacaoEstoque;
use App\Models\OrdemServico;
use App\Models\Servico;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * O único lugar que muda o estoque. Quem precisar de mais ou menos peças
 * chama um destes métodos: o número e o livro andam sempre juntos.
 */
class Estoque
{
    public function entrada(Servico $peca, int $quantidade, ?User $quem, ?string $observacao = null): MovimentacaoEstoque
    {
        return $this->movimentar($peca, TipoMovimentacao::Entrada, $quantidade, $quem, observacao: $observacao);
    }

    /** O uso numa ordem: tira da prateleira. */
    public function baixar(Servico $peca, int $quantidade, OrdemServico $ordem, ?User $quem): MovimentacaoEstoque
    {
        return $this->movimentar($peca, TipoMovimentacao::Saida, -$quantidade, $quem, $ordem);
    }

    /** A peça não foi usada: volta para a prateleira. */
    public function devolver(Servico $peca, int $quantidade, OrdemServico $ordem, ?User $quem): MovimentacaoEstoque
    {
        return $this->movimentar($peca, TipoMovimentacao::Devolucao, $quantidade, $quem, $ordem);
    }

    /** Contagem física: diz quanto TEM, e o sistema calcula a diferença. */
    public function ajustarPara(Servico $peca, int $contado, ?User $quem, string $motivo): ?MovimentacaoEstoque
    {
        return DB::transaction(function () use ($peca, $contado, $quem, $motivo) {
            $atual = $this->travar($peca);
            $diferenca = $contado - $atual->estoque;

            // Contou o mesmo que o sistema diz: não há o que lançar.
            if ($diferenca === 0) {
                return null;
            }

            return $this->movimentar($atual, TipoMovimentacao::Ajuste, $diferenca, $quem, observacao: $motivo);
        }, attempts: 3);
    }

    /** @param  int  $quantidade  Com sinal: positivo entra, negativo sai. */
    private function movimentar(Servico $peca, TipoMovimentacao $tipo, int $quantidade, ?User $quem, ?OrdemServico $ordem = null, ?string $observacao = null): MovimentacaoEstoque
    {
        return DB::transaction(function () use ($peca, $tipo, $quantidade, $quem, $ordem, $observacao) {
            // lockForUpdate: quem chegar depois ESPERA e lê o estoque já atualizado.
            $atual = $this->travar($peca);
            $novo = $atual->estoque + $quantidade;

            if ($novo < 0) {
                throw new RegraDaOficina("Estoque insuficiente de {$atual->nome}: restam {$atual->estoque}.");
            }

            $atual->update(['estoque' => $novo]);

            return $atual->movimentacoes()->create([
                'tipo' => $tipo,
                'quantidade' => $quantidade,
                'saldo_apos' => $novo,
                'ordem_servico_id' => $ordem?->id,
                'user_id' => $quem?->id,
                'observacao' => $observacao,
            ]);
        }, attempts: 3);
    }

    private function travar(Servico $peca): Servico
    {
        // withTrashed: a peça pode ter saído do catálogo, mas as ordens antigas ainda a devolvem.
        $atual = Servico::withTrashed()->lockForUpdate()->findOrFail($peca->id);

        if ($atual->tipo !== TipoServico::Peca) {
            throw new RegraDaOficina("{$atual->nome} é um serviço: não tem estoque.");
        }

        return $atual;
    }
}
