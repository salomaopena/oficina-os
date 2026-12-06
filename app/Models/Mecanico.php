<?php

namespace App\Models;

use App\Enums\Nivel;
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
    use HasFactory, SoftDeletes;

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

    public function ordens(): HasMany
    {
        return $this->hasMany(OrdemServico::class);
    }
}
