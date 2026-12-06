<?php

namespace App\Models;

use App\Enums\DecisaoDoOrcamento;
use App\Enums\SituacaoDoOrcamento;
use App\Models\Concerns\TemCodigoNaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

#[Table('orcamentos')]
#[Fillable(['user_id', 'total', 'assinatura', 'expira_em'])]
class Orcamento extends Model
{
    use TemCodigoNaUrl;

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'expira_em' => 'datetime',
            'decidido_em' => 'datetime',
            'decisao' => DecisaoDoOrcamento::class,
        ];
    }

    public function ordemServico(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class);
    }

    public function enviadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function expirou(): bool
    {
        return $this->expira_em->isPast();
    }

    /** Este orçamento ainda descreve o que está na ordem? */
    public function confereComAOrdem(): bool
    {
        return hash_equals($this->assinatura, $this->ordemServico->assinaturaDosItens());
    }

    public function situacao(): SituacaoDoOrcamento
    {
        if ($this->decisao === DecisaoDoOrcamento::Recusado) {
            return SituacaoDoOrcamento::Recusado;
        }

        if (! $this->confereComAOrdem()) {
            return SituacaoDoOrcamento::Desatualizado;
        }

        return match (true) {
            $this->decisao === DecisaoDoOrcamento::Aprovado => SituacaoDoOrcamento::Aprovado,
            $this->expirou() => SituacaoDoOrcamento::Vencido,
            default => SituacaoDoOrcamento::Aguardando,
        };
    }

    /**
     * O endereço que o cliente recebe. Assinado: qualquer letra mudada invalida.
     * Como a validade fica guardada, o MESMO link pode ser gerado de novo (para copiar ou reenviar).
     */
    public function link(): string
    {
        return URL::temporarySignedRoute('orcamentos.mostrar', $this->expira_em, ['orcamento' => $this]);
    }

    /** O endereço do formulário da resposta, também assinado. */
    public function linkDaResposta(): string
    {
        return URL::temporarySignedRoute('orcamentos.decidir', $this->expira_em, ['orcamento' => $this]);
    }
}
