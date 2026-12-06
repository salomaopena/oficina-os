<?php

namespace App\Ordens;

use App\Enums\DecisaoDoOrcamento;
use App\Enums\SituacaoDoOrcamento;
use App\Enums\StatusOs;
use App\Exceptions\RegraDaOficina;
use App\Models\Orcamento;
use App\Models\OrdemServico;
use App\Models\User;
use App\Notifications\OrcamentoParaAprovar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

/**
 * Propor e responder. A resposta vem de alguém SEM login: por isso cada regra
 * é conferida de novo, com a ordem trancada, no momento em que a pessoa clica.
 */
class Orcamentos
{
    public function enviar(OrdemServico $ordem, User $quem): Orcamento
    {
        return DB::transaction(function () use ($ordem, $quem) {
            $atual = OrdemServico::lockForUpdate()->findOrFail($ordem->id);

            if ($atual->status !== StatusOs::Pendente) {
                throw new RegraDaOficina('Só uma ordem pendente recebe orçamento: o serviço ainda não começou.');
            }

            if (! $atual->itens()->exists()) {
                throw new RegraDaOficina('Lance ao menos um serviço ou peça antes de enviar o orçamento.');
            }

            $atual->load('cliente.user');

            if ($atual->cliente->trashed() || ! $atual->cliente->user || $atual->cliente->user->trashed()) {
                throw new RegraDaOficina('O cadastro do cliente foi excluído: não há para quem enviar.');
            }

            $orcamento = $atual->orcamentos()->create([
                'user_id' => $quem->id,
                'total' => $atual->total,
                'assinatura' => $atual->assinaturaDosItens(),
                'expira_em' => now()->addDays((int) config('oficina.orcamento_dias'))->endOfDay(),
            ]);

            $atual->registrarHistorico($atual->status, $atual->status, $quem, 'Orçamento de '.$this->moeda($atual->total).' enviado ao cliente');

            $atual->cliente->user->notify(new OrcamentoParaAprovar($orcamento));

            return $orcamento;
        }, attempts: 3);
    }

    public function responder(Orcamento $orcamento, DecisaoDoOrcamento $decisao, ?string $motivo, ?string $ip): Orcamento
    {
        return DB::transaction(function () use ($orcamento, $decisao, $motivo, $ip) {
            // Trancamos a ORDEM: se a recepção mexe nos itens no mesmo instante, um dos dois espera.
            $ordem = OrdemServico::lockForUpdate()->findOrFail($orcamento->ordem_servico_id);
            $atual = Orcamento::findOrFail($orcamento->id);
            $atual->setRelation('ordemServico', $ordem);

            if ($atual->decisao !== null) {
                throw new RegraDaOficina('Este orçamento já foi respondido.');
            }

            if ($atual->expirou()) {
                throw new RegraDaOficina('O prazo deste orçamento terminou. Peça um novo à oficina.');
            }

            if ($ordem->orcamentos()->where('id', '>', $atual->id)->exists()) {
                throw new RegraDaOficina('A oficina enviou um orçamento mais novo. Use o link mais recente.');
            }

            if ($ordem->status !== StatusOs::Pendente) {
                throw new RegraDaOficina('O serviço já começou ou foi encerrado: este orçamento não vale mais.');
            }

            // O ponto principal: o cliente aprova O QUE VIU. Se os itens mudaram depois, não vale.
            if ($atual->situacao() === SituacaoDoOrcamento::Desatualizado) {
                throw new RegraDaOficina('Os itens da ordem mudaram depois do envio. Peça um novo orçamento à oficina.');
            }

            $atual->forceFill([
                'decisao' => $decisao,
                'decidido_em' => now(),
                'decidido_ip' => $ip,
                'motivo' => $decisao === DecisaoDoOrcamento::Recusado ? $motivo : null,
            ])->save();

            $texto = $decisao === DecisaoDoOrcamento::Aprovado
                ? 'Cliente aprovou o orçamento de '.$this->moeda($atual->total)
                : 'Cliente recusou o orçamento de '.$this->moeda($atual->total).($motivo ? ": {$motivo}" : '');

            // Sem usuário: quem respondeu foi o cliente, pelo link.
            $ordem->registrarHistorico($ordem->status, $ordem->status, null, $texto);

            return $atual;
        }, attempts: 3);
    }

    private function moeda(float|string $valor): string
    {
        return Number::currency((float) $valor, in: 'BRL', locale: 'pt_BR');
    }
}
