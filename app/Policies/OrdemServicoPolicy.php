<?php

namespace App\Policies;

use App\Enums\CodigoPerfil;
use App\Enums\Permissao;
use App\Enums\StatusOs;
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
        return $user->pode(Permissao::OrdensCriar);
    }

    /** Editar: quem tem o privilégio e enxerga a ordem, enquanto ela está aberta. */
    public function update(User $user, OrdemServico $ordem): bool
    {
        return $user->pode(Permissao::OrdensEditar)
            && $this->view($user, $ordem)
            && $ordem->status->estaAberta();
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
        return $user->ehDaEquipe()
            || $this->ehOClienteDa($user, $ordem)
            || ($this->view($user, $ordem) && $user->pode(Permissao::PagamentosReceber, Permissao::PagamentosEstornar));
    }

    /** Quem fica no balcão recebe. */
    public function receber(User $user, OrdemServico $ordem): bool
    {
        return $user->pode(Permissao::PagamentosReceber) && $this->view($user, $ordem);
    }

    /** Desfazer um recebimento é decisão do administrador, salvo quem ele autorizar. */
    public function estornar(User $user, OrdemServico $ordem): bool
    {
        return $user->pode(Permissao::PagamentosEstornar) && $this->view($user, $ordem);
    }

    /** Quem enxerga a ordem enxerga as fotos: o cliente também, é a prova do estado do carro. */
    public function verFotos(User $user, OrdemServico $ordem): bool
    {
        return $this->view($user, $ordem);
    }

    /** Fotografar vale para ordem aberta ou já entregue; numa cancelada não há mais o que provar. */
    public function enviarFotos(User $user, OrdemServico $ordem): bool
    {
        return $user->pode(Permissao::FotosEnviar)
            && $this->view($user, $ordem)
            && $ordem->status !== StatusOs::Cancelada;
    }

    /** Apagar prova é decisão do administrador, salvo quem ele autorizar. */
    public function excluirFotos(User $user, OrdemServico $ordem): bool
    {
        return $user->pode(Permissao::FotosExcluir) && $this->view($user, $ordem);
    }

    /** Quem enxerga a ordem vê em que pé está o orçamento. O link, só quem o envia. */
    public function verOrcamento(User $user, OrdemServico $ordem): bool
    {
        return $this->view($user, $ordem);
    }

    /** Só uma ordem pendente tem o que orçar: depois que o serviço começa, o combinado está feito. */
    public function enviarOrcamento(User $user, OrdemServico $ordem): bool
    {
        return $user->pode(Permissao::OrcamentosEnviar)
            && $this->view($user, $ordem)
            && $ordem->status === StatusOs::Pendente;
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
