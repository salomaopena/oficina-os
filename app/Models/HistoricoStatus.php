<?php

namespace App\Models;

use App\Enums\StatusOs;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('historico_status')]
#[Fillable(['user_id', 'status_anterior', 'status_novo', 'observacao'])]
class HistoricoStatus extends Model
{
    // A tabela só tem created_at: um registro de histórico nunca muda.
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'status_anterior' => StatusOs::class,
            'status_novo' => StatusOs::class,
        ];
    }

    /** Registro em que o status não mudou. */
    public function ehAnotacao(): bool
    {
        return $this->status_anterior === $this->status_novo;
    }

    public function ordemServico(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
