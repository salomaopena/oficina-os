<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['nome', 'grupo', 'icone', 'rota', 'padrao_ativo', 'ordem', 'ativo'])]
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

    /** Itens ativos liberados para algum perfil do usuário, sem repetição. */
    #[Scope]
    protected function visivelPara(Builder $query, User $user): void
    {
        $query->where('ativo', true)
            ->whereHas('perfis', fn (Builder $q) => $q->whereIn('codigo', $user->codigosDePerfil()))
            ->orderBy('ordem');
    }
}
