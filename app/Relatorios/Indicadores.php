<?php

namespace App\Relatorios;

use App\Enums\StatusOs;
use App\Models\OrdemServico;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Os números que viram gráfico. */
class Indicadores
{
    /**
     * O total das ordens concluídas em cada um dos últimos meses.
     *
     * @return Collection<int, array{rotulo: string, valor: float}>
     */
    public static function faturamentoPorMes(int $meses = 6): Collection
    {
        $inicio = today()->startOfMonth()->subMonths($meses - 1);

        // Agrupamos no PHP: funções de data mudam de um banco para outro
        // (o nosso é MariaDB, os testes usam SQLite).
        $totais = OrdemServico::where('status', StatusOs::Concluida)
            ->whereDate('data_saida', '>=', $inicio)
            ->get(['data_saida', 'total'])
            ->groupBy(fn (OrdemServico $ordem) => $ordem->data_saida->format('Y-m'))
            ->map(fn (Collection $ordens) => $ordens->sum('total'));

        // Percorremos o calendário, não o resultado: mês sem venda aparece com zero.
        return collect(range(0, $meses - 1))->map(function (int $passo) use ($inicio, $totais) {
            $mes = $inicio->copy()->addMonths($passo);

            return [
                'rotulo' => Str::ucfirst($mes->translatedFormat('M/y')),
                'valor' => round((float) $totais->get($mes->format('Y-m'), 0), 2),
            ];
        });
    }

    /**
     * Quantas ordens há em cada status, entre as que a pessoa pode ver.
     *
     * @return Collection<int, array{rotulo: string, status: string, valor: int}>
     */
    public static function ordensPorStatus(User $usuario): Collection
    {
        $contagem = OrdemServico::visivelPara($usuario)
            ->toBase()
            ->selectRaw('status, count(*) as quantidade')
            ->groupBy('status')
            ->pluck('quantidade', 'status');

        return collect(StatusOs::cases())->map(fn (StatusOs $status) => [
            'rotulo' => $status->rotulo(),
            'status' => $status->value,
            'valor' => (int) $contagem->get($status->value, 0),
        ]);
    }
}
