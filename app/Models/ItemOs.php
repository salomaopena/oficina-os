<?php

namespace App\Models;

use App\Models\Concerns\TemCodigoNaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('itens_os')]
#[Fillable(['servico_id', 'mecanico_id', 'quantidade', 'preco_unitario'])]
class ItemOs extends Model
{
    use TemCodigoNaUrl;

    /** Criou, mudou ou apagou um item? O total da ordem é refeito sozinho. */
    protected static function booted(): void
    {
        $recalcular = function (ItemOs $item) {
            $item->ordemServico()->first()?->recalcularTotal();
        };

        static::saved($recalcular);
        static::deleted($recalcular);
    }

    /** O catálogo hoje cobra um valor diferente do que foi combinado nesta ordem? */
    public function precoMudou(): bool
    {
        return $this->preco_unitario !== $this->servico->preco;
    }

    protected function casts(): array
    {
        return [
            'preco_unitario' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function ordemServico(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class);
    }

    /** Quem executou (só serviços; peça e item antigo ficam sem). */
    public function mecanico(): BelongsTo
    {
        return $this->belongsTo(Mecanico::class)->withTrashed();
    }

    public function servico(): BelongsTo
    {
        return $this->belongsTo(Servico::class)->withTrashed();
    }
}
