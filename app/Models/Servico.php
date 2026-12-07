<?php

namespace App\Models;

use App\Enums\TipoMovimentacao;
use App\Enums\TipoServico;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\TemCodigoNaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Number;

#[Fillable(['nome', 'descricao', 'tipo', 'preco', 'estoque', 'ativo'])]
class Servico extends Model
{
    use Auditavel, HasFactory, SoftDeletes, TemCodigoNaUrl;

    public function entidadeDaTrilha(): string
    {
        return 'servico';
    }

    public function camposForaDaTrilha(): array
    {
        // O estoque tem o livro-razão (aula 67); aqui só o que o cadastro muda.
        return ['estoque'];
    }

    /** Peça cadastrada com estoque já nasce com a primeira linha do livro. */
    protected static function booted(): void
    {
        static::created(function (Servico $servico) {
            if ($servico->tipo === TipoServico::Peca && $servico->estoque > 0) {
                $servico->movimentacoes()->create([
                    'tipo' => TipoMovimentacao::SaldoInicial,
                    'quantidade' => $servico->estoque,
                    'saldo_apos' => $servico->estoque,
                    'observacao' => 'Cadastro da peça',
                ]);
            }
        });
    }

    /** O livro do estoque desta peça. */
    public function movimentacoes(): HasMany
    {
        return $this->hasMany(MovimentacaoEstoque::class);
    }

    /** Lançamentos deste item em ordens de serviço. */
    public function itens(): HasMany
    {
        return $this->hasMany(ItemOs::class);
    }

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
