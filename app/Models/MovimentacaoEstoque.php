<?php

namespace App\Models;

use App\Enums\TipoMovimentacao;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Table('movimentacoes_estoque')]
#[Fillable(['tipo', 'quantidade', 'saldo_apos', 'ordem_servico_id', 'user_id', 'observacao'])]
class MovimentacaoEstoque extends Model
{
    /** Só tem created_at: uma linha do livro nunca é alterada. */
    const UPDATED_AT = null;

    /** Livro não se apaga nem se rasura: errou? Lance outra linha que corrige. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Uma movimentação de estoque não pode ser alterada.'));
        static::deleting(fn () => throw new LogicException('Uma movimentação de estoque não pode ser apagada.'));
    }

    protected function casts(): array
    {
        return ['tipo' => TipoMovimentacao::class];
    }

    public function servico(): BelongsTo
    {
        return $this->belongsTo(Servico::class)->withTrashed();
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
