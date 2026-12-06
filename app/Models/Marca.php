<?php

namespace App\Models;

use App\Models\Concerns\TemCodigoNaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['nome'])]
class Marca extends Model
{
    use HasFactory, SoftDeletes, TemCodigoNaUrl;

    /** Filtra pelo nome. Sem termo, não filtra nada. */
    #[Scope]
    protected function busca(Builder $query, ?string $termo): void
    {
        $query->when($termo, fn (Builder $q) => $q->where('nome', 'like', "%{$termo}%"));
    }

    public function modelos(): HasMany
    {
        return $this->hasMany(Modelo::class);
    }
}
