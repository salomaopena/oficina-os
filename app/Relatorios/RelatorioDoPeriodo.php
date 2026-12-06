<?php

namespace App\Relatorios;

use App\Enums\FormaPagamento;
use App\Enums\StatusOs;
use App\Enums\TipoServico;
use App\Models\ItemOs;
use App\Models\Mecanico;
use App\Models\OrdemServico;
use App\Models\Pagamento;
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

    /**
     * O que ENTROU no caixa no período, pela data do pagamento (não da ordem).
     * Faturamento é o que se vendeu; recebido é o que se cobrou. Estornos não contam.
     *
     * @return array{total: float, porForma: Collection<int, array{forma: string, total: float}>}
     */
    public function recebido(): array
    {
        // O escopo de soft delete já deixa de fora os pagamentos estornados.
        $linhas = Pagamento::query()
            ->whereDate('pago_em', '>=', $this->inicio)
            ->whereDate('pago_em', '<=', $this->fim)
            ->toBase()
            ->selectRaw('forma, sum(valor) as total')
            ->groupBy('forma')
            ->orderByDesc('total')
            ->get();

        return [
            'total' => round((float) $linhas->sum('total'), 2),
            'porForma' => $linhas->map(fn (object $linha) => [
                'forma' => FormaPagamento::from($linha->forma)->rotulo(),
                'total' => round((float) $linha->total, 2),
            ]),
        ];
    }

    /**
     * A mão de obra de cada mecânico: o que ELE executou, item por item.
     * Diferente do porMecanico, aqui nada se repete: cada item tem um só executor,
     * então a soma das linhas bate com o total de serviços do período.
     * A comissão é um percentual combinado com a oficina (config).
     */
    public function produtividade(): Collection
    {
        $linhas = ItemOs::query()
            ->whereHas('ordemServico', fn (Builder $q) => $this->noPeriodo($q, StatusOs::Concluida))
            ->whereHas('servico', fn (Builder $q) => $q->withTrashed()->where('tipo', TipoServico::Servico))
            ->toBase()
            ->selectRaw('mecanico_id, count(*) as itens, sum(subtotal) as total')
            ->groupBy('mecanico_id')
            ->orderByDesc('total')
            ->get();

        $mecanicos = Mecanico::withTrashed()->with('user')->findMany($linhas->pluck('mecanico_id')->filter())->keyBy('id');
        $percentual = (float) config('oficina.comissao');

        return $linhas->map(fn (object $linha) => [
            // Itens lançados antes da aula 65 não têm executor.
            'nome' => $linha->mecanico_id ? $mecanicos[$linha->mecanico_id]->user->name : 'Não informado',
            'itens' => (int) $linha->itens,
            'total' => (float) $linha->total,
            'comissao' => $linha->mecanico_id ? round((float) $linha->total * $percentual / 100, 2) : null,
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
