<?php

namespace App\Policies;

use App\Enums\CodigoPerfil;
use App\Enums\Permissao;
use App\Models\Cliente;
use App\Models\User;

class ClientePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->pode(Permissao::ClientesVer);
    }

    public function view(User $user, Cliente $cliente): bool
    {
        return $user->pode(Permissao::ClientesVer);
    }

    public function create(User $user): bool
    {
        return $user->pode(Permissao::ClientesCriar);
    }

    public function update(User $user, Cliente $cliente): bool
    {
        // Depois de anonimizado, o cadastro não se reescreve: digitar de volta os dados desfaria o pedido da pessoa.
        return $user->pode(Permissao::ClientesEditar) && $cliente->user->anonimizado_em === null && $this->podeMexerNaConta($user, $cliente);
    }

    public function delete(User $user, Cliente $cliente): bool
    {
        return $user->pode(Permissao::ClientesExcluir) && $this->podeMexerNaConta($user, $cliente);
    }

    /**
     * Nenhum privilégio vale mais que isto: quem não é administrador não mexe no cadastro de
     * quem também é da equipe. Trocando o e-mail e pedindo uma senha nova, tomaria a conta de um administrador.
     */
    private function podeMexerNaConta(User $user, Cliente $cliente): bool
    {
        return $user->temPerfil(CodigoPerfil::Admin) || $this->ehSoCliente($cliente);
    }

    private function ehSoCliente(Cliente $cliente): bool
    {
        return $cliente->user->loadMissing('perfis')->perfis
            ->every(fn ($perfil) => $perfil->codigo === CodigoPerfil::Cliente->value);
    }
}
