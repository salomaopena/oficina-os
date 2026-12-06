<?php

namespace App\Models;

use App\Enums\Nivel;
use App\Models\Concerns\TemCodigoNaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'especialidade_id', 'nivel', 'hora_inicio', 'hora_fim'])]
class Mecanico extends Model
{
    use HasFactory, SoftDeletes, TemCodigoNaUrl;

    protected function casts(): array
    {
        return ['nivel' => Nivel::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function especialidade(): BelongsTo
    {
        return $this->belongsTo(Especialidade::class);
    }

    public function habilidades(): BelongsToMany
    {
        return $this->belongsToMany(Habilidade::class);
    }

    /** As ordens em que é o responsável. */
    public function ordens(): HasMany
    {
        return $this->hasMany(OrdemServico::class);
    }

    /** As ordens em que entrou como apoio. */
    public function ordensDeApoio(): BelongsToMany
    {
        return $this->belongsToMany(OrdemServico::class);
    }
}
