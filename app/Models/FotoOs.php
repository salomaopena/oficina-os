<?php

namespace App\Models;

use App\Enums\MomentoDaFoto;
use App\Models\Concerns\TemCodigoNaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('fotos_os')]
#[Fillable(['user_id', 'caminho', 'momento', 'legenda'])]
class FotoOs extends Model
{
    use TemCodigoNaUrl;

    protected function casts(): array
    {
        return ['momento' => MomentoDaFoto::class];
    }

    public function ordemServico(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class);
    }

    /** Quem tirou a foto. */
    public function enviadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}
