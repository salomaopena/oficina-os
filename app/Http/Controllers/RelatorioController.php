<?php

namespace App\Http\Controllers;

use App\Http\Requests\RelatorioRequest;
use App\Models\OrdemServico;
use App\Relatorios\Csv;
use App\Relatorios\RelatorioDoPeriodo;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RelatorioController extends Controller
{
    public function index(RelatorioRequest $request): View
    {
        $relatorio = new RelatorioDoPeriodo($request->inicio(), $request->fim());

        return view('relatorios.index', [
            'relatorio' => $relatorio,
            'resumo' => $relatorio->resumo(),
            'recebido' => $relatorio->recebido(),
            'porMecanico' => $relatorio->porMecanico(),
            'produtividade' => $relatorio->produtividade(),
            'itens' => $relatorio->itensQueMaisRenderam(),
        ]);
    }

    public function exportar(RelatorioRequest $request): StreamedResponse
    {
        $relatorio = new RelatorioDoPeriodo($request->inicio(), $request->fim());

        return Csv::baixar(
            "relatorio-{$relatorio->inicio->toDateString()}-a-{$relatorio->fim->toDateString()}.csv",
            ['OS', 'Saída', 'Cliente', 'Placa', 'Veículo', 'Mecânico responsável', 'Apoio', 'Total'],
            // lazy(): busca aos poucos, sem carregar anos de ordens na memória.
            $relatorio->ordens()->lazy(200)->map(fn (OrdemServico $ordem) => [
                $ordem->id,
                $ordem->data_saida->format('d/m/Y'),
                $ordem->cliente->user->name,
                $ordem->veiculo->placa,
                $ordem->veiculo->descricao,
                $ordem->mecanico->user->name,
                $ordem->apoio->pluck('user.name')->implode('; '),
                number_format((float) $ordem->total, 2, ',', ''),
            ]),
        );
    }
}
