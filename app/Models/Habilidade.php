<?php

namespace App\Models;

use App\Models\Concerns\TemCodigoNaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['nome'])]
class Habilidade extends Model
{
    use TemCodigoNaUrl;

    public function mecanicos(): BelongsToMany
    {
        return $this->belongsToMany(Mecanico::class);
    }
}
