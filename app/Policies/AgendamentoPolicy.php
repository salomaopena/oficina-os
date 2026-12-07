<?php

namespace App\Policies;

use App\Enums\Permissao;
use App\Enums\StatusDoAgendamento;
use App\Models\Agendamento;
use App\Models\User;

class AgendamentoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->pode(Permissao::AgendaVer, Permissao::AgendaGerir);
    }

    public function create(User $user): bool
    {
        return $user->pode(Permissao::AgendaGerir);
    }

    /** Cancelar ou dar falta: só de quem ainda vai chegar. */
    public function encerrar(User $user, Agendamento $agendamento): bool
    {
        return $user->pode(Permissao::AgendaGerir) && $agendamento->status === StatusDoAgendamento::Agendado;
    }
}
