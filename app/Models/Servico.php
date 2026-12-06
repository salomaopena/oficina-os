<?php

namespace App\Models;

use App\Enums\TipoServico;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Number;

#[Fillable(['nome', 'descricao', 'tipo', 'preco', 'estoque', 'ativo'])]
class Servico extends Model
{
    use SoftDeletes;

    #[Scope]
    protected function busca(Builder $query, ?string $termo): void
    {
        $query->when($termo, fn (Builder $q) => $q->where('nome', 'like', "%{$termo}%"));
    }

    /** "Filtro de óleo - R$ 45,00 (30 em estoque)" */
    public function descricaoParaEscolha(): string
    {
        $texto = "{$this->nome} - ".Number::currency($this->preco, in: 'BRL', locale: 'pt_BR');

        return $this->tipo === TipoServico::Peca ? "{$texto} ({$this->estoque} em estoque)" : $texto;
    }

    protected function casts(): array
    {
        return [
            'tipo' => TipoServico::class,
            'preco' => 'decimal:2',
            'ativo' => 'boolean',
        ];
    }
}
