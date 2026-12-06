<?php

namespace App\Models;

use App\Models\Concerns\TemCodigoNaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome'])]
class Especialidade extends Model
{
    use TemCodigoNaUrl;

    public function mecanicos(): HasMany
    {
        return $this->hasMany(Mecanico::class);
    }
}
