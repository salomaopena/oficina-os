<?php

namespace App\Models;

use App\Enums\Permissao;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['nome', 'grupo', 'icone', 'rota', 'padrao_ativo', 'permissao', 'ordem', 'ativo'])]
class Menu extends Model
{
    protected function casts(): array
    {
        return ['ativo' => 'boolean'];
    }

    public function perfis(): BelongsToMany
    {
        return $this->belongsToMany(Perfil::class);
    }

    /** O item pede um privilégio? Então só ele conta; sem privilégio, vale o perfil. */
    public function liberadoPara(User $user): bool
    {
        return $this->permissao === null || $user->pode(Permissao::from($this->permissao));
    }

    /** Itens ativos liberados para algum perfil do usuário, sem repetição. */
    #[Scope]
    protected function visivelPara(Builder $query, User $user): void
    {
        $query->where('ativo', true)
            // Item com privilégio entra aqui e é conferido em liberadoPara(); os demais, pelo perfil.
            ->where(fn (Builder $q) => $q->whereNotNull('permissao')
                ->orWhereHas('perfis', fn (Builder $p) => $p->whereIn('codigo', $user->codigosDePerfil())))
            ->orderBy('ordem');
    }
}
