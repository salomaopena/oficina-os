<?php

namespace App\Agenda;

use App\Enums\StatusOs;
use App\Models\Agendamento;
use App\Models\User;
use App\Models\Veiculo;
use App\Notifications\LembreteDeHorario;
use App\Notifications\LembreteDeRevisao;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Quem deve receber um lembrete hoje, e o envio. Roda sozinho, sem ninguém olhando:
 * por isso cada lembrete é "reivindicado" ANTES de sair. Se o comando rodar duas vezes ao mesmo tempo
 * (cron atrasado, alguém rodando à mão), só uma das execuções consegue reivindicar, e o cliente recebe uma mensagem.
 */
class Lembretes
{
    /** Quem tem horário de agora até o fim de amanhã e ainda não foi avisado. */
    public function dosHorarios(bool $simular = false): int
    {
        $enviados = 0;

        $horarios = Agendamento::ocupando()
            ->whereNull('lembrete_enviado_em')
            ->where('inicio', '>', now())
            ->where('inicio', '<=', now()->addDay()->endOfDay())
            ->with(['cliente.user', 'veiculo.modelo.marca'])
            ->orderBy('inicio')
            ->get();

        foreach ($horarios as $horario) {
            $usuario = $horario->cliente->user;

            if (! $this->podeReceber($usuario) || $horario->cliente->trashed()) {
                continue;
            }

            if (! $simular) {
                // O "update ... where lembrete_enviado_em is null" é a reivindicação: devolve 1 só para quem chegou primeiro.
                $ganhou = Agendamento::whereKey($horario->id)->whereNull('lembrete_enviado_em')->update(['lembrete_enviado_em' => now()]);

                if ($ganhou === 0) {
                    continue;
                }

                $usuario->notify(new LembreteDeHorario($horario));
            }

            $enviados++;
        }

        return $enviados;
    }

    /** Quem aceitou lembretes de revisão e não volta à oficina há tempo. */
    public function deRevisao(bool $simular = false): int
    {
        $enviados = 0;
        $meses = (int) config('oficina.lembretes.revisao_meses');
        $corte = now()->subMonths($meses);
        $abertas = array_values(array_filter(StatusOs::cases(), fn (StatusOs $s) => $s->estaAberta()));

        $veiculos = Veiculo::query()
            ->where('ativo', true)
            ->whereHas('cliente.user', fn (Builder $q) => $q->whereNotNull('lembretes_revisao_em')->where('ativo', true)->whereNull('deleted_at'))
            // Já foi atendido alguma vez...
            ->whereHas('ordens', fn (Builder $q) => $q->where('status', StatusOs::Concluida))
            // ...mas não há ordem aberta, nem visita recente...
            // (o "ou" vai dentro de um grupo, senão ele escaparia da ligação com ESTE veículo)
            ->whereDoesntHave('ordens', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->whereIn('status', $abertas)
                ->orWhere(fn (Builder $q) => $q->where('status', StatusOs::Concluida)->where('data_saida', '>', $corte->toDateString()))))
            // ...nem horário marcado pela frente...
            ->whereDoesntHave('agendamentos', fn (Builder $q) => $q->ocupando()->where('inicio', '>=', now()))
            // ...e o último lembrete foi há mais de um período (ou nunca houve).
            ->where(fn (Builder $q) => $q->whereNull('lembrete_revisao_em')->orWhere('lembrete_revisao_em', '<=', $corte))
            ->withMax(['ordens as ultima_visita' => fn (Builder $q) => $q->where('status', StatusOs::Concluida)], 'data_saida')
            ->with(['cliente.user', 'modelo.marca'])
            ->get();

        foreach ($veiculos as $veiculo) {
            $usuario = $veiculo->cliente->user;

            if (! $this->podeReceber($usuario) || $veiculo->cliente->trashed()) {
                continue;
            }

            if (! $simular) {
                $ganhou = Veiculo::whereKey($veiculo->id)
                    ->where(fn (Builder $q) => $q->whereNull('lembrete_revisao_em')->orWhere('lembrete_revisao_em', '<=', $corte))
                    ->update(['lembrete_revisao_em' => now()]);

                if ($ganhou === 0) {
                    continue;
                }

                $usuario->notify(new LembreteDeRevisao($veiculo, (int) Carbon::parse($veiculo->ultima_visita)->diffInMonths(now())));
            }

            $enviados++;
        }

        return $enviados;
    }

    private function podeReceber(?User $usuario): bool
    {
        return $usuario !== null && $usuario->ativo && ! $usuario->trashed();
    }
}
