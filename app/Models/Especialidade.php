<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome'])]
class Especialidade extends Model
{
    public function mecanicos(): HasMany
    {
        return $this->hasMany(Mecanico::class);
    }
}
