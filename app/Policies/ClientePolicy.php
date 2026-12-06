<?php

namespace App\Policies;

use App\Enums\CodigoPerfil;
use App\Models\Cliente;
use App\Models\User;

class ClientePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->ehDaEquipe();
    }

    public function view(User $user, Cliente $cliente): bool
    {
        return $user->ehDaEquipe();
    }

    public function create(User $user): bool
    {
        return $user->ehDaEquipe();
    }

    public function update(User $user, Cliente $cliente): bool
    {
        if ($user->temPerfil(CodigoPerfil::Admin)) {
            return true;
        }

        // O atendente não mexe no cadastro de quem também é da equipe: trocando o
        // e-mail e pedindo uma senha nova, ele tomaria a conta de um administrador.
        return $user->temPerfil(CodigoPerfil::Atendente) && $this->ehSoCliente($cliente);
    }

    public function delete(User $user, Cliente $cliente): bool
    {
        return $this->update($user, $cliente);
    }

    private function ehSoCliente(Cliente $cliente): bool
    {
        return $cliente->user->loadMissing('perfis')->perfis
            ->every(fn ($perfil) => $perfil->codigo === CodigoPerfil::Cliente->value);
    }
}
