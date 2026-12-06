<?php

namespace App\Ordens;

use App\Enums\FormaPagamento;
use App\Enums\StatusOs;
use App\Exceptions\RegraDaOficina;
use App\Models\OrdemServico;
use App\Models\Pagamento;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

/**
 * Receber e estornar mexe no dinheiro: com a ordem trancada, para duas pessoas
 * não receberem o mesmo saldo ao mesmo tempo.
 */
class Pagamentos
{
    public function registrar(OrdemServico $ordem, float $valor, FormaPagamento $forma, Carbon $pagoEm, User $quem, ?string $observacao = null): Pagamento
    {
        return DB::transaction(function () use ($ordem, $valor, $forma, $pagoEm, $quem, $observacao) {
            $atual = OrdemServico::lockForUpdate()->findOrFail($ordem->id);

            if ($atual->status === StatusOs::Cancelada) {
                throw new RegraDaOficina('Uma ordem cancelada não recebe pagamento.');
            }

            // saldo() já vem arredondado em centavos: sem isso, 0,1 + 0,2 não seria 0,3.
            if (round($valor, 2) > $atual->saldo()) {
                throw new RegraDaOficina('O valor passa do saldo da ordem: restam '.$this->moeda($atual->saldo()).'.');
            }

            $pagamento = $atual->pagamentos()->create([
                'user_id' => $quem->id,
                'valor' => $valor,
                'forma' => $forma,
                'pago_em' => $pagoEm,
                'observacao' => $observacao,
            ]);

            $atual->registrarHistorico($atual->status, $atual->status, $quem, "Pagamento de {$this->moeda($valor)} ({$forma->rotulo()})");

            return $pagamento;
        }, attempts: 3);
    }

    public function estornar(OrdemServico $ordem, Pagamento $pagamento, User $quem): void
    {
        DB::transaction(function () use ($ordem, $pagamento, $quem) {
            $atual = OrdemServico::lockForUpdate()->findOrFail($ordem->id);

            // Relemos: se outra pessoa já estornou, não estornamos duas vezes.
            $pagamento = $atual->pagamentos()->lockForUpdate()->findOrFail($pagamento->id);

            $pagamento->delete();

            $atual->registrarHistorico($atual->status, $atual->status, $quem, "Pagamento de {$this->moeda((float) $pagamento->valor)} estornado");
        }, attempts: 3);
    }

    private function moeda(float $valor): string
    {
        return Number::currency($valor, in: 'BRL', locale: 'pt_BR');
    }
}
