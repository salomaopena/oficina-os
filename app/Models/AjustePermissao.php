<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/** Um privilégio que o administrador deu a mais, ou tirou, de UMA pessoa. */
#[Table('permissao_user')]
#[Fillable(['user_id', 'permissao', 'concedida'])]
class AjustePermissao extends Model
{
    protected function casts(): array
    {
        return ['concedida' => 'boolean'];
    }
}
