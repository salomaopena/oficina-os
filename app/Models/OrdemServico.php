<?php

namespace App\Models;

use App\Enums\StatusOs;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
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
        return $this->belongsTo(Cliente::class);
    }

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class);
    }

    public function mecanico(): BelongsTo
    {
        return $this->belongsTo(Mecanico::class);
    }

    public function itens(): HasMany
    {
        return $this->hasMany(ItemOs::class);
    }

    public function historico(): HasMany
    {
        return $this->hasMany(HistoricoStatus::class);
    }

    /** O total nunca é digitado: é sempre a soma dos itens. */
    public function recalcularTotal(): void
    {
        $this->total = $this->itens()->sum('subtotal');
        $this->save();
    }
}
