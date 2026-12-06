<?php

namespace App\Policies;

use App\Enums\CodigoPerfil;
use App\Models\User;
use App\Models\Veiculo;

class VeiculoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->ehDaEquipe() || $user->temPerfil(CodigoPerfil::Cliente);
    }

    public function view(User $user, Veiculo $veiculo): bool
    {
        return $user->ehDaEquipe()
            || ($user->temPerfil(CodigoPerfil::Cliente) && $user->cliente?->id === $veiculo->cliente_id);
    }

    public function create(User $user): bool
    {
        return $user->ehDaEquipe();
    }

    public function update(User $user, Veiculo $veiculo): bool
    {
        return $user->ehDaEquipe();
    }

    public function delete(User $user, Veiculo $veiculo): bool
    {
        return $user->ehDaEquipe();
    }
}
