<?php

namespace App\Models;

use App\Enums\TipoServico;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['nome', 'descricao', 'tipo', 'preco', 'estoque', 'ativo'])]
class Servico extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'tipo' => TipoServico::class,
            'preco' => 'decimal:2',
            'ativo' => 'boolean',
        ];
    }
}
