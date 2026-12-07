<?php

namespace App\Models;

use App\Enums\FormaPagamento;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\TemCodigoNaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'valor', 'forma', 'pago_em', 'observacao'])]
class Pagamento extends Model
{
    use Auditavel, HasFactory, SoftDeletes, TemCodigoNaUrl;

    public function entidadeDaTrilha(): string
    {
        return 'pagamento';
    }

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'forma' => FormaPagamento::class,
            'pago_em' => 'date',
        ];
    }

    public function ordemServico(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class);
    }

    /** Quem recebeu o dinheiro. */
    public function recebidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}
