<?php

namespace App\Models;

use App\Enums\CodigoPerfil;
use App\Enums\SituacaoDoOrcamento;
use App\Enums\SituacaoPagamento;
use App\Enums\StatusOs;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\TemCodigoNaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

#[Table('ordens_servico')]
#[Fillable(['cliente_id', 'veiculo_id', 'mecanico_id', 'data_entrada', 'data_saida', 'status', 'observacoes'])]
class OrdemServico extends Model
{
    use Auditavel, HasFactory, SoftDeletes, TemCodigoNaUrl;

    public function entidadeDaTrilha(): string
    {
        return 'ordem';
    }

    protected function casts(): array
    {
        return [
            'status' => StatusOs::class,
            'data_entrada' => 'date',
            'data_saida' => 'date',
            'total' => 'decimal:2',
        ];
    }

    public function cliente(): BelongsTo
    {
        // withTrashed(): o histórico continua legível mesmo depois da exclusão.
        return $this->belongsTo(Cliente::class)->withTrashed();
    }

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class)->withTrashed();
    }

    public function mecanico(): BelongsTo
    {
        return $this->belongsTo(Mecanico::class)->withTrashed();
    }

    /** Outros especialistas chamados para a mesma ordem (além do responsável). */
    public function apoio(): BelongsToMany
    {
        return $this->belongsToMany(Mecanico::class)->withTimestamps();
    }

    /** O responsável primeiro, depois o apoio. Precisa de `mecanico` e `apoio` carregados. */
    public function equipe(): Collection
    {
        return collect([$this->mecanico])->merge($this->apoio);
    }

    /** Este mecânico trabalha nesta ordem, como responsável ou como apoio? */
    public function envolve(?Mecanico $mecanico): bool
    {
        if (! $mecanico) {
            return false;
        }

        if ($mecanico->id === $this->mecanico_id) {
            return true;
        }

        // Usa a lista carregada, quando há; senão, uma consulta só.
        return $this->relationLoaded('apoio')
            ? $this->apoio->contains('id', $mecanico->id)
            : $this->apoio()->whereKey($mecanico->id)->exists();
    }

    public function itens(): HasMany
    {
        return $this->hasMany(ItemOs::class);
    }

    /** Cada envio de orçamento é uma linha: o último é o que vale. */
    public function orcamentos(): HasMany
    {
        return $this->hasMany(Orcamento::class)->oldest('id');
    }

    /** No máximo uma: o cliente avalia a ordem uma vez. */
    public function avaliacao(): HasOne
    {
        return $this->hasOne(Avaliacao::class);
    }

    public function orcamentoAtual(): HasOne
    {
        return $this->hasOne(Orcamento::class)->latestOfMany();
    }

    /**
     * A impressão digital do que foi proposto: serviço, quantidade e preço de cada item.
     * Se qualquer um mudar, a assinatura muda, e a aprovação antiga deixa de valer.
     */
    public function assinaturaDosItens(): string
    {
        $itens = $this->itens()->orderBy('servico_id')->orderBy('id')->get(['servico_id', 'quantidade', 'preco_unitario'])
            ->map(fn (ItemOs $item) => [$item->servico_id, (int) $item->quantidade, number_format((float) $item->preco_unitario, 2, '.', '')])
            ->all();

        return hash('sha256', json_encode($itens));
    }

    /** O último orçamento enviado, já ligado a esta ordem (a situação dele depende dos itens dela). */
    public function orcamentoVigente(): ?Orcamento
    {
        $orcamento = $this->relationLoaded('orcamentoAtual') ? $this->orcamentoAtual : $this->orcamentoAtual()->first();

        return $orcamento?->setRelation('ordemServico', $this);
    }

    /** O cliente aprovou, e o que aprovou ainda é o que está na ordem. */
    public function orcamentoAprovado(): bool
    {
        return $this->orcamentoVigente()?->situacao() === SituacaoDoOrcamento::Aprovado;
    }

    public function fotos(): HasMany
    {
        return $this->hasMany(FotoOs::class)->oldest('id');
    }

    public function pagamentos(): HasMany
    {
        return $this->hasMany(Pagamento::class)->oldest('pago_em')->oldest('id');
    }

    /** O que já entrou. Usa a soma da consulta (withSum), se ela veio junto. */
    public function totalPago(): float
    {
        // withSum devolve null quando não há pagamento: a chave presente já é a resposta.
        return array_key_exists('pagamentos_sum_valor', $this->attributes)
            ? (float) $this->pagamentos_sum_valor
            : (float) $this->pagamentos()->sum('valor');
    }

    /** O que falta receber. */
    public function saldo(): float
    {
        return round((float) $this->total - $this->totalPago(), 2);
    }

    public function situacaoDoPagamento(): SituacaoPagamento
    {
        $pago = $this->totalPago();

        return match (true) {
            (float) $this->total <= 0 => SituacaoPagamento::SemValor,
            $pago <= 0 => SituacaoPagamento::EmAberto,
            $this->saldo() > 0 => SituacaoPagamento::Parcial,
            default => SituacaoPagamento::Quitado,
        };
    }

    public function historico(): HasMany
    {
        return $this->hasMany(HistoricoStatus::class)->oldest('id');
    }

    /** Só as que ainda podem mudar. */
    #[Scope]
    protected function abertas(Builder $query): void
    {
        $query->whereIn('status', StatusOs::abertas());
    }

    /** As ordens em que o mecânico trabalha: como responsável OU como apoio. */
    #[Scope]
    protected function doMecanico(Builder $query, int $mecanicoId): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('mecanico_id', $mecanicoId)
            ->orWhereHas('apoio', fn (Builder $a) => $a->whereKey($mecanicoId)));
    }

    /** Aplica os filtros preenchidos; os vazios não fazem nada. */
    #[Scope]
    protected function filtrar(Builder $query, array $filtros): void
    {
        $query
            ->when($filtros['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filtros['mecanico_id'] ?? null, fn (Builder $q, $id) => $q->doMecanico((int) $id))
            ->when($filtros['de'] ?? null, fn (Builder $q, $de) => $q->whereDate('data_entrada', '>=', $de))
            ->when($filtros['ate'] ?? null, fn (Builder $q, $ate) => $q->whereDate('data_entrada', '<=', $ate))
            ->when($filtros['busca'] ?? null, fn (Builder $q, $termo) => $q->where(function (Builder $q) use ($termo) {
                $q->whereHas('veiculo', fn (Builder $v) => $v->where('placa', 'like', "%{$termo}%"))
                    ->orWhereHas('cliente.user', fn (Builder $u) => $u->where('name', 'like', "%{$termo}%"));

                // Só números? Então pode ser o número da ordem.
                if (ctype_digit($termo)) {
                    $q->orWhere('id', $termo);
                }
            }));
    }

    /** A mesma regra da Policy, aplicada em listas: cada um vê o que é seu. */
    #[Scope]
    protected function visivelPara(Builder $query, User $user): void
    {
        if ($user->ehDaEquipe()) {
            return;
        }

        $query->where(function (Builder $q) use ($user) {
            // Sem nenhum perfil que se aplique, não aparece nada.
            $q->whereRaw('1 = 0');

            if ($user->temPerfil(CodigoPerfil::Mecanico) && $user->mecanico) {
                $q->orWhere(fn (Builder $m) => $m->doMecanico($user->mecanico->id));
            }

            if ($user->temPerfil(CodigoPerfil::Cliente) && $user->cliente) {
                $q->orWhere('cliente_id', $user->cliente->id);
            }
        });
    }

    /** Quem fez o quê, e quando. */
    public function registrarHistorico(?StatusOs $anterior, StatusOs $novo, ?User $quem, ?string $observacao = null): HistoricoStatus
    {
        return $this->historico()->create([
            'user_id' => $quem?->id,
            'status_anterior' => $anterior,
            'status_novo' => $novo,
            'observacao' => $observacao,
        ]);
    }

    /** Há quantos dias o carro entrou. */
    public function diasNaOficina(): int
    {
        return (int) $this->data_entrada->diffInDays(today());
    }

    /** O total nunca é digitado: é sempre a soma dos itens. */
    public function recalcularTotal(): void
    {
        $this->total = $this->itens()->sum('subtotal');
        $this->save();
    }
}
