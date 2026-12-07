<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\TemCodigoNaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'documento'])]
class Cliente extends Model
{
    use Auditavel, HasFactory, SoftDeletes, TemCodigoNaUrl;

    public function entidadeDaTrilha(): string
    {
        return 'cliente';
    }

    /** Dado pessoal: a trilha registra QUE mudou, não o valor. */
    public function auditaValores(): bool
    {
        return false;
    }

    /** Procura pelo documento, ou pelo nome/e-mail do usuário ligado ao cliente. */
    #[Scope]
    protected function busca(Builder $query, ?string $termo): void
    {
        $query->when($termo, fn (Builder $q) => $q->where(
            fn (Builder $q) => $q->where('documento', 'like', "%{$termo}%")
                ->orWhereHas('user', fn (Builder $u) => $u->busca($termo))
        ));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function veiculos(): HasMany
    {
        return $this->hasMany(Veiculo::class);
    }

    public function ordens(): HasMany
    {
        return $this->hasMany(OrdemServico::class);
    }
}
