<?php

namespace App\Policies;

use App\Enums\CodigoPerfil;
use App\Enums\Permissao;
use App\Models\User;
use App\Models\Veiculo;

class VeiculoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->pode(Permissao::VeiculosVer);
    }

    public function view(User $user, Veiculo $veiculo): bool
    {
        // O privilégio dá o direito de ver; o perfil decide quais carros (o cliente, só os seus).
        return $user->pode(Permissao::VeiculosVer)
            && ($user->ehDaEquipe()
                || ($user->temPerfil(CodigoPerfil::Cliente) && $user->cliente?->id === $veiculo->cliente_id));
    }

    public function create(User $user): bool
    {
        return $user->pode(Permissao::VeiculosCriar);
    }

    public function update(User $user, Veiculo $veiculo): bool
    {
        return $user->pode(Permissao::VeiculosEditar);
    }

    public function delete(User $user, Veiculo $veiculo): bool
    {
        return $user->pode(Permissao::VeiculosExcluir);
    }
}
