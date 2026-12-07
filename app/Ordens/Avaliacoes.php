<?php

namespace App\Ordens;

use App\Enums\StatusOs;
use App\Exceptions\RegraDaOficina;
use App\Models\Avaliacao;
use App\Models\OrdemServico;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

/**
 * O cliente avalia o atendimento SEM login, com um link assinado. Como no orçamento,
 * a regra é conferida de novo na hora de gravar, com a ordem trancada.
 */
class Avaliacoes
{
    public function link(OrdemServico $ordem): string
    {
        return URL::temporarySignedRoute('avaliacoes.mostrar', $this->validade(), ['ordem' => $ordem]);
    }

    public function linkDaResposta(OrdemServico $ordem): string
    {
        return URL::temporarySignedRoute('avaliacoes.responder', $this->validade(), ['ordem' => $ordem]);
    }

    public function registrar(OrdemServico $ordem, int $nota, ?string $comentario): Avaliacao
    {
        if ($nota < 1 || $nota > 5) {
            throw new RegraDaOficina('A nota vai de 1 a 5.');
        }

        return DB::transaction(function () use ($ordem, $nota, $comentario) {
            // Trancamos a ORDEM: dois cliques ao mesmo tempo (ou o link aberto em dois aparelhos) esperam a vez.
            $atual = OrdemServico::lockForUpdate()->findOrFail($ordem->id);

            if ($atual->status !== StatusOs::Concluida) {
                throw new RegraDaOficina('Só é possível avaliar uma ordem concluída.');
            }

            if ($atual->avaliacao()->exists()) {
                throw new RegraDaOficina('Esta ordem já foi avaliada. Obrigado!');
            }

            $avaliacao = new Avaliacao(['nota' => $nota, 'comentario' => $comentario !== null && trim($comentario) !== '' ? trim($comentario) : null]);
            $avaliacao->ordemServico()->associate($atual)->save();

            $atual->registrarHistorico($atual->status, $atual->status, null, "Avaliação do cliente: {$nota} de 5");

            return $avaliacao;
        }, attempts: 3);
    }

    private function validade(): \DateTimeInterface
    {
        return now()->addDays((int) config('oficina.avaliacao_dias'))->endOfDay();
    }
}
