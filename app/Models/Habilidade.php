<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['nome'])]
class Habilidade extends Model
{
    public function mecanicos(): BelongsToMany
    {
        return $this->belongsToMany(Mecanico::class);
    }
}
