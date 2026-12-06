<?php

namespace App\Ordens;

use App\Enums\StatusOs;
use App\Exceptions\RegraDaOficina;
use App\Models\OrdemServico;
use App\Models\User;
use App\Notifications\OrdemConcluida;
use Illuminate\Support\Facades\DB;

class MudarStatus
{
    public function __construct(private ItensDaOrdem $itens) {}

    public function __invoke(OrdemServico $ordem, StatusOs $novo, User $quem, ?string $observacao = null): void
    {
        DB::transaction(function () use ($ordem, $novo, $quem, $observacao) {
            // Relemos com bloqueio: dois cliques ao mesmo tempo não mudam duas vezes.
            $atual = OrdemServico::lockForUpdate()->findOrFail($ordem->id);
            $anterior = $atual->status;

            if (! $anterior->podeMudarPara($novo)) {
                throw new RegraDaOficina("Uma ordem \"{$anterior->rotulo()}\" não pode passar para \"{$novo->rotulo()}\".");
            }

            // Regra opcional da oficina: o serviço só começa com o orçamento aprovado.
            if (config('oficina.exigir_aprovacao')
                && $anterior === StatusOs::Pendente
                && in_array($novo, [StatusOs::EmAndamento, StatusOs::Concluida], true)
                && ! $atual->orcamentoAprovado()) {
                throw new RegraDaOficina('Esta oficina só começa o serviço depois que o cliente aprova o orçamento.');
            }

            if ($novo === StatusOs::Concluida && ! $atual->itens()->exists()) {
                throw new RegraDaOficina('Lance ao menos um serviço ou peça antes de concluir.');
            }

            if ($novo === StatusOs::Cancelada && $atual->pagamentos()->exists()) {
                throw new RegraDaOficina('Esta ordem já recebeu pagamento. Estorne os pagamentos antes de cancelar.');
            }

            if ($novo === StatusOs::Cancelada) {
                // As peças não foram usadas. Os itens ficam registrados na ordem.
                $atual->itens()->get()->each(fn ($item) => $this->itens->devolverAoEstoque($item, $atual, $quem));
            }

            $atual->update([
                'status' => $novo,
                'data_saida' => $novo->estaAberta() ? null : today(),
            ]);

            $atual->registrarHistorico($anterior, $novo, $quem, $observacao);

            if ($novo === StatusOs::Concluida) {
                $this->avisarCliente($atual);
            }
        }, attempts: 3);
    }

    /** Cliente excluído não recebe e-mail. */
    private function avisarCliente(OrdemServico $ordem): void
    {
        $cliente = $ordem->cliente;

        if ($cliente->trashed() || ! $cliente->user || $cliente->user->trashed()) {
            return;
        }

        $cliente->user->notify(new OrdemConcluida($ordem));
    }
}
