<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('avaliacoes')]
#[Fillable(['nota', 'comentario'])]
class Avaliacao extends Model
{
    /** Nota até esta é "pede retorno": alguém da oficina deve procurar o cliente. */
    public const NOTA_QUE_PEDE_RETORNO = 2;

    protected function casts(): array
    {
        return ['nota' => 'integer'];
    }

    public function ordemServico(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class);
    }

    public function pedeRetorno(): bool
    {
        return $this->nota <= self::NOTA_QUE_PEDE_RETORNO;
    }
}
