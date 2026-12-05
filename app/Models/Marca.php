<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['nome'])]
class Marca extends Model
{
    use SoftDeletes;

    public function modelos(): HasMany
    {
        return $this->hasMany(Modelo::class);
    }
}
