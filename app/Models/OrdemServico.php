<?php

namespace App\Models;

use App\Enums\CodigoPerfil;
use App\Enums\StatusOs;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('ordens_servico')]
#[Fillable(['cliente_id', 'veiculo_id', 'mecanico_id', 'data_entrada', 'data_saida', 'status', 'observacoes'])]
class OrdemServico extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => StatusOs::class,
            'data_entrada' => 'date',
            'data_saida' => 'date',
            'total' => 'decimal:2',
        ];
    }

    public function cliente(): BelongsTo
    {
        // withTrashed(): o histórico continua legível mesmo depois da exclusão.
        return $this->belongsTo(Cliente::class)->withTrashed();
    }

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class)->withTrashed();
    }

    public function mecanico(): BelongsTo
    {
        return $this->belongsTo(Mecanico::class)->withTrashed();
    }

    public function itens(): HasMany
    {
        return $this->hasMany(ItemOs::class);
    }

    public function historico(): HasMany
    {
        return $this->hasMany(HistoricoStatus::class);
    }

    /** Só as que ainda podem mudar. */
    #[Scope]
    protected function abertas(Builder $query): void
    {
        $query->whereIn('status', StatusOs::abertas());
    }

    /** A mesma regra da Policy, aplicada em listas: cada um vê o que é seu. */
    #[Scope]
    protected function visivelPara(Builder $query, User $user): void
    {
        if ($user->ehDaEquipe()) {
            return;
        }

        $query->where(function (Builder $q) use ($user) {
            // Sem nenhum perfil que se aplique, não aparece nada.
            $q->whereRaw('1 = 0');

            if ($user->temPerfil(CodigoPerfil::Mecanico) && $user->mecanico) {
                $q->orWhere('mecanico_id', $user->mecanico->id);
            }

            if ($user->temPerfil(CodigoPerfil::Cliente) && $user->cliente) {
                $q->orWhere('cliente_id', $user->cliente->id);
            }
        });
    }

    /** O total nunca é digitado: é sempre a soma dos itens. */
    public function recalcularTotal(): void
    {
        $this->total = $this->itens()->sum('subtotal');
        $this->save();
    }
}
