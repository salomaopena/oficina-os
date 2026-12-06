<?php

namespace App\Relatorios;

use App\Enums\StatusOs;
use App\Models\ItemOs;
use App\Models\Mecanico;
use App\Models\OrdemServico;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Os números de um período. Conta o que foi CONCLUÍDO entre as duas datas:
 * é a data de saída que diz quando o dinheiro entrou.
 */
class RelatorioDoPeriodo
{
    public function __construct(public Carbon $inicio, public Carbon $fim) {}

    /** @return array{quantidade: int, total: float, ticketMedio: float, canceladas: int} */
    public function resumo(): array
    {
        $quantidade = $this->concluidas()->count();
        $total = (float) $this->concluidas()->sum('total');

        return [
            'quantidade' => $quantidade,
            'total' => $total,
            // Sem ordens não há média, e não se divide por zero.
            'ticketMedio' => $quantidade > 0 ? $total / $quantidade : 0.0,
            'canceladas' => $this->noPeriodo(OrdemServico::query(), StatusOs::Cancelada)->count(),
        ];
    }

    /**
     * Quem participou de quanto, do maior para o menor. Uma ordem com vários
     * mecânicos conta para CADA um deles: por isso as linhas podem somar mais
     * que o total do período. O banco soma; o PHP só dá nome.
     */
    public function porMecanico(): Collection
    {
        // Duas listas de (mecânico, total da ordem): os responsáveis e os de apoio.
        $responsaveis = $this->concluidas()->toBase()->select('mecanico_id', 'total');

        $apoio = DB::table('mecanico_ordem_servico')
            ->joinSub($this->concluidas()->select('id', 'total'), 'o', 'o.id', '=', 'mecanico_ordem_servico.ordem_servico_id')
            ->select('mecanico_ordem_servico.mecanico_id', 'o.total');

        $linhas = DB::query()
            ->fromSub($responsaveis->unionAll($apoio), 'participacoes')
            ->selectRaw('mecanico_id, count(*) as quantidade, sum(total) as total')
            ->groupBy('mecanico_id')
            ->orderByDesc('total')
            ->get();

        $mecanicos = Mecanico::withTrashed()->with('user')->findMany($linhas->pluck('mecanico_id'))->keyBy('id');

        return $linhas->map(fn (object $linha) => [
            'nome' => $mecanicos[$linha->mecanico_id]->user->name,
            'quantidade' => (int) $linha->quantidade,
            'total' => (float) $linha->total,
        ]);
    }

    /** Os serviços e peças que mais renderam. */
    public function itensQueMaisRenderam(int $limite = 10): Collection
    {
        return ItemOs::query()
            ->whereHas('ordemServico', fn (Builder $q) => $this->noPeriodo($q, StatusOs::Concluida))
            ->selectRaw('servico_id, sum(quantidade) as quantidade, sum(subtotal) as total')
            ->groupBy('servico_id')
            ->orderByDesc('total')
            ->limit($limite)
            ->with('servico')
            ->get();
    }

    /** As ordens concluídas no período, na ordem em que saíram. */
    public function ordens(): Builder
    {
        return $this->concluidas()
            ->with(['cliente.user', 'veiculo.modelo.marca', 'mecanico.user', 'apoio.user'])
            ->orderBy('data_saida')
            ->orderBy('id');
    }

    private function concluidas(): Builder
    {
        return $this->noPeriodo(OrdemServico::query(), StatusOs::Concluida);
    }

    private function noPeriodo(Builder $query, StatusOs $status): Builder
    {
        return $query->where('status', $status)
            ->whereDate('data_saida', '>=', $this->inicio)
            ->whereDate('data_saida', '<=', $this->fim);
    }
}
