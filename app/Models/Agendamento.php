<?php

namespace App\Models;

use App\Enums\StatusDoAgendamento;
use App\Models\Concerns\TemCodigoNaUrl;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['cliente_id', 'veiculo_id', 'inicio', 'fim', 'motivo', 'user_id'])]
class Agendamento extends Model
{
    use TemCodigoNaUrl;

    protected function casts(): array
    {
        return [
            'inicio' => 'datetime',
            'fim' => 'datetime',
            'lembrete_enviado_em' => 'datetime',
            'status' => StatusDoAgendamento::class,
        ];
    }

    /** Só quem ainda vai chegar. */
    #[Scope]
    protected function ocupando(Builder $query): void
    {
        $query->where('status', StatusDoAgendamento::Agendado);
    }

    /**
     * Quem está marcado em algum momento do intervalo. Dois intervalos se sobrepõem
     * quando cada um começa ANTES de o outro terminar: 10h–11h e 11h–12h NÃO se sobrepõem.
     */
    #[Scope]
    protected function sobrepondo(Builder $query, CarbonInterface $inicio, CarbonInterface $fim): void
    {
        $query->where('inicio', '<', $fim)->where('fim', '>', $inicio);
    }

    #[Scope]
    protected function noDia(Builder $query, CarbonInterface $dia): void
    {
        $query->where('inicio', '>=', $dia->copy()->startOfDay())->where('inicio', '<=', $dia->copy()->endOfDay());
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class)->withTrashed();
    }

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class)->withTrashed();
    }

    public function ordemServico(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class);
    }

    public function marcadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}
