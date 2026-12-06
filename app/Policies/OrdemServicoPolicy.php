<?php

namespace App\Policies;

use App\Enums\CodigoPerfil;
use App\Models\OrdemServico;
use App\Models\User;

class OrdemServicoPolicy
{
    /** Todo usuário com perfil vê a lista (filtrada pelo que é dele). */
    public function viewAny(User $user): bool
    {
        return $user->codigosDePerfil()->isNotEmpty();
    }

    /** O quadro é a tela de quem trabalha: equipe e mecânicos. */
    public function verQuadro(User $user): bool
    {
        return $user->ehDaEquipe()
            || ($user->temPerfil(CodigoPerfil::Mecanico) && $user->mecanico !== null);
    }

    public function view(User $user, OrdemServico $ordem): bool
    {
        return $user->ehDaEquipe()
            || $this->ehOMecanicoDa($user, $ordem)
            || $this->ehOClienteDa($user, $ordem);
    }

    public function create(User $user): bool
    {
        return $user->ehDaEquipe();
    }

    /** Editar: só a equipe, e só enquanto a ordem está aberta. */
    public function update(User $user, OrdemServico $ordem): bool
    {
        return $user->ehDaEquipe() && $ordem->status->estaAberta();
    }

    /** Lançar e remover itens: a mesma regra de editar. */
    public function gerenciarItens(User $user, OrdemServico $ordem): bool
    {
        return $this->update($user, $ordem);
    }

    /** Muda o status: o administrador ou qualquer mecânico da ordem (responsável ou apoio). */
    public function mudarStatus(User $user, OrdemServico $ordem): bool
    {
        return $user->temPerfil(CodigoPerfil::Admin)
            || $this->ehOMecanicoDa($user, $ordem);
    }

    /** Anotações internas e nomes de quem fez: equipe e mecânicos da ordem. */
    public function verBastidores(User $user, OrdemServico $ordem): bool
    {
        return $user->ehDaEquipe() || $this->ehOMecanicoDa($user, $ordem);
    }

    /** O dinheiro da ordem: a equipe e o dono do carro. O mecânico não precisa. */
    public function verPagamentos(User $user, OrdemServico $ordem): bool
    {
        return $user->ehDaEquipe() || $this->ehOClienteDa($user, $ordem);
    }

    /** Quem fica no balcão recebe. */
    public function receber(User $user, OrdemServico $ordem): bool
    {
        return $user->ehDaEquipe();
    }

    /** Desfazer um recebimento é decisão do administrador. */
    public function estornar(User $user, OrdemServico $ordem): bool
    {
        return $user->temPerfil(CodigoPerfil::Admin);
    }

    public function anotar(User $user, OrdemServico $ordem): bool
    {
        return $ordem->status->estaAberta() && $this->verBastidores($user, $ordem);
    }

    /** Qualquer mecânico da ordem: o responsável ou um dos de apoio. */
    private function ehOMecanicoDa(User $user, OrdemServico $ordem): bool
    {
        return $user->temPerfil(CodigoPerfil::Mecanico)
            && $ordem->envolve($user->mecanico);
    }

    private function ehOClienteDa(User $user, OrdemServico $ordem): bool
    {
        return $user->temPerfil(CodigoPerfil::Cliente)
            && $user->cliente?->id === $ordem->cliente_id;
    }
}
