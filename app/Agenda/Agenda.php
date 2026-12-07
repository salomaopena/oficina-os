<?php

namespace App\Agenda;

use App\Enums\StatusDoAgendamento;
use App\Exceptions\RegraDaOficina;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\User;
use App\Models\Veiculo;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Marcar, cancelar e dar baixa. As regras moram aqui, não na tela: valem de qualquer porta de entrada. */
class Agenda
{
    public function marcar(Cliente $cliente, Veiculo $veiculo, CarbonInterface $inicio, string $motivo, User $quem): Agendamento
    {
        if ($veiculo->cliente_id !== $cliente->id || ! $veiculo->ativo || $veiculo->trashed()) {
            throw new RegraDaOficina('Esse veículo não é deste cliente, ou não está mais ativo.');
        }

        if ($cliente->trashed()) {
            throw new RegraDaOficina('O cadastro do cliente foi excluído.');
        }

        if ($inicio->lte(now())) {
            throw new RegraDaOficina('Escolha um horário no futuro.');
        }

        if (! Horarios::inicios($inicio)->contains(fn ($h) => $h->equalTo($inicio))) {
            throw new RegraDaOficina('A oficina não atende nesse horário. Veja o expediente na agenda do dia.');
        }

        $fim = Horarios::fim($inicio);

        // Duas pessoas marcando o último horário no mesmo segundo: sem trava, as duas passariam
        // na conferência e a oficina ficaria com uma vaga a mais. A trava faz uma esperar a outra.
        return $this->trancada(fn () => DB::transaction(function () use ($cliente, $veiculo, $inicio, $fim, $motivo, $quem) {
            if (Agendamento::ocupando()->where('veiculo_id', $veiculo->id)->sobrepondo($inicio, $fim)->exists()) {
                throw new RegraDaOficina('Este veículo já tem um horário marcado nesse período.');
            }

            if (Horarios::vagasLivres($inicio) < 1) {
                throw new RegraDaOficina('Esse horário já está lotado. Escolha outro.');
            }

            return Agendamento::create([
                'cliente_id' => $cliente->id,
                'veiculo_id' => $veiculo->id,
                'inicio' => $inicio,
                'fim' => $fim,
                'motivo' => $motivo,
                'user_id' => $quem->id,
            ]);
        }));
    }

    /** Cancelou ou faltou. "Compareceu" só acontece ao abrir a ordem. */
    public function encerrar(Agendamento $agendamento, StatusDoAgendamento $para): Agendamento
    {
        if (! in_array($para, [StatusDoAgendamento::Cancelado, StatusDoAgendamento::Faltou], true)) {
            throw new RegraDaOficina('Esse status não se escolhe: o cliente "comparece" quando a ordem é aberta.');
        }

        return DB::transaction(function () use ($agendamento, $para) {
            $atual = Agendamento::lockForUpdate()->findOrFail($agendamento->id);

            if ($atual->status !== StatusDoAgendamento::Agendado) {
                throw new RegraDaOficina("Este horário já está como {$atual->status->rotulo()}.");
            }

            // O status não é "fillable" de propósito: só este código o muda, nunca um formulário.
            $atual->forceFill(['status' => $para])->save();

            return $atual;
        });
    }

    /** Quando o cliente chega e a ordem é aberta, dentro da transação da ordem. */
    public function darBaixaPelaOrdem(Agendamento $agendamento, int $ordemId, Cliente $cliente, Veiculo $veiculo): void
    {
        $atual = Agendamento::lockForUpdate()->findOrFail($agendamento->id);

        if ($atual->status !== StatusDoAgendamento::Agendado) {
            throw new RegraDaOficina("Este horário já está como {$atual->status->rotulo()}.");
        }

        if ($atual->cliente_id !== $cliente->id || $atual->veiculo_id !== $veiculo->id) {
            throw new RegraDaOficina('A ordem tem de ser do mesmo cliente e do mesmo veículo do horário marcado.');
        }

        $atual->forceFill(['status' => StatusDoAgendamento::Compareceu, 'ordem_servico_id' => $ordemId])->save();
    }

    private function trancada(callable $acao): mixed
    {
        try {
            return Cache::lock('agenda', 10)->block(5, $acao);
        } catch (LockTimeoutException) {
            throw new RegraDaOficina('A agenda está ocupada com outra marcação. Tente de novo em instantes.');
        }
    }
}
