<?php

namespace App\Ordens;

use App\Enums\StatusOs;
use App\Exceptions\RegraDaOficina;
use App\Models\OrdemServico;
use App\Models\User;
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

            if ($novo === StatusOs::Concluida && ! $atual->itens()->exists()) {
                throw new RegraDaOficina('Lance ao menos um serviço ou peça antes de concluir.');
            }

            if ($novo === StatusOs::Cancelada) {
                // As peças não foram usadas. Os itens ficam registrados na ordem.
                $atual->itens()->get()->each(fn ($item) => $this->itens->devolverAoEstoque($item));
            }

            $atual->update([
                'status' => $novo,
                'data_saida' => $novo->estaAberta() ? null : today(),
            ]);

            $atual->registrarHistorico($anterior, $novo, $quem, $observacao);
        }, attempts: 3);
    }
}
