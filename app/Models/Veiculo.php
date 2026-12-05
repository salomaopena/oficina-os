<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['cliente_id', 'modelo_id', 'placa', 'ano', 'km_atual', 'foto', 'ativo'])]
class Veiculo extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['ativo' => 'boolean'];
    }

    /** "Fiat Uno": marca e modelo juntos. */
    protected function descricao(): Attribute
    {
        return Attribute::get(fn () => "{$this->modelo->marca->nome} {$this->modelo->nome}");
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function modelo(): BelongsTo
    {
        return $this->belongsTo(Modelo::class);
    }

    public function ordens(): HasMany
    {
        return $this->hasMany(OrdemServico::class);
    }
}
