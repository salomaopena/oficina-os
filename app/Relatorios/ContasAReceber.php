<?php

namespace App\Relatorios;

use App\Enums\StatusOs;
use App\Models\OrdemServico;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * O que a oficina já entregou e ainda não recebeu por inteiro.
 * Só conta ordem CONCLUÍDA: ordem aberta ainda pode mudar de valor, e a cancelada não deve nada.
 */
class ContasAReceber
{
    /** Faixas de atraso, em dias desde a saída do carro. */
    public const FAIXAS = ['Até 30 dias' => [0, 30], '31 a 60 dias' => [31, 60], 'Mais de 60 dias' => [61, null]];

    public function __construct(private ?Carbon $hoje = null)
    {
        $this->hoje ??= today();
    }

    /**
     * As ordens com saldo, as mais antigas primeiro. Cada uma traz `em_aberto`,
     * calculado pelo banco: total menos o que foi pago (estornos não contam).
     *
     * @return Collection<int, OrdemServico>
     */
    public function ordens(): Collection
    {
        // Total menos o que foi pago (pagamento estornado tem deleted_at e não conta).
        $falta = 'ordens_servico.total - coalesce((select sum(valor) from pagamentos
            where pagamentos.ordem_servico_id = ordens_servico.id and pagamentos.deleted_at is null), 0)';

        return OrdemServico::query()
            ->where('status', StatusOs::Concluida)
            ->select('ordens_servico.*')
            ->selectRaw("$falta as em_aberto")
            // Meio centavo de folga: o decimal pode vir como número de vírgula flutuante.
            // (whereRaw, não having: o SQLite só aceita having junto com group by.)
            ->whereRaw("$falta > 0.004")
            ->with(['cliente.user', 'veiculo'])
            ->orderBy('data_saida')
            ->orderBy('id')
            ->get();
    }

    /** @return array{total: float, quantidade: int, faixas: array<string, float>} */
    public function resumo(): array
    {
        $ordens = $this->ordens();

        $faixas = collect(self::FAIXAS)->map(fn (array $limites) => round(
            $ordens->filter(fn (OrdemServico $o) => $this->naFaixa($this->diasDeAtraso($o), $limites))->sum('em_aberto'), 2
        ));

        return [
            'total' => round((float) $ordens->sum('em_aberto'), 2),
            'quantidade' => $ordens->count(),
            'faixas' => $faixas->all(),
        ];
    }

    /**
     * Quanto cada cliente deve, do maior para o menor.
     *
     * @return Collection<int, array{cliente: string, ordens: int, total: float}>
     */
    public function porCliente(): Collection
    {
        return $this->ordens()
            ->groupBy('cliente_id')
            ->map(fn (Collection $ordens) => [
                'cliente' => $ordens->first()->cliente->user->name,
                'ordens' => $ordens->count(),
                'total' => round((float) $ordens->sum('em_aberto'), 2),
            ])
            ->sortByDesc('total')
            ->values();
    }

    public function diasDeAtraso(OrdemServico $ordem): int
    {
        return (int) $ordem->data_saida->startOfDay()->diffInDays($this->hoje, false);
    }

    private function naFaixa(int $dias, array $limites): bool
    {
        [$de, $ate] = $limites;

        return $dias >= $de && ($ate === null || $dias <= $ate);
    }
}
