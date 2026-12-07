<?php

namespace App\Models;

use App\Enums\CodigoPerfil;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\TemCodigoNaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['cliente_id', 'modelo_id', 'placa', 'ano', 'km_atual', 'foto', 'ativo'])]
class Veiculo extends Model
{
    use Auditavel, HasFactory, SoftDeletes, TemCodigoNaUrl;

    public function entidadeDaTrilha(): string
    {
        return 'veiculo';
    }

    protected function casts(): array
    {
        return ['ativo' => 'boolean', 'lembrete_revisao_em' => 'datetime'];
    }

    /** "Fiat Uno": marca e modelo juntos. */
    protected function descricao(): Attribute
    {
        return Attribute::get(fn () => "{$this->modelo->marca->nome} {$this->modelo->nome}");
    }

    /** A mesma regra da Policy, aplicada em listas. */
    #[Scope]
    protected function visivelPara(Builder $query, User $user): void
    {
        if ($user->ehDaEquipe()) {
            return;
        }

        $cliente = $user->temPerfil(CodigoPerfil::Cliente) ? $user->cliente : null;

        $cliente
            ? $query->where('cliente_id', $cliente->id)
            : $query->whereRaw('1 = 0');
    }

    #[Scope]
    protected function busca(Builder $query, ?string $termo): void
    {
        $query->when($termo, fn (Builder $q) => $q->where(
            fn (Builder $q) => $q->where('placa', 'like', "%{$termo}%")
                ->orWhereHas('modelo', fn (Builder $m) => $m->busca($termo))
        ));
    }

    /** "ABC1D23 - Fiat Uno": o que aparece nas listas de escolha. */
    protected function identificacao(): Attribute
    {
        return Attribute::get(fn () => "{$this->placa} - {$this->descricao}");
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class)->withTrashed();
    }

    public function modelo(): BelongsTo
    {
        return $this->belongsTo(Modelo::class)->withTrashed();
    }

    public function ordens(): HasMany
    {
        return $this->hasMany(OrdemServico::class);
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class);
    }
}
