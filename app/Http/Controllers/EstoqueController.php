<?php

namespace App\Http\Controllers;

use App\Enums\TipoServico;
use App\Estoque\Estoque;
use App\Http\Requests\AjusteDeEstoqueRequest;
use App\Http\Requests\EntradaDeEstoqueRequest;
use App\Models\Servico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EstoqueController extends Controller
{
    public function __construct(private Estoque $estoque) {}

    public function index(Request $request): View
    {
        $pecas = Servico::busca($request->query('busca'))
            ->where('tipo', TipoServico::Peca)
            ->orderBy('nome')
            ->paginate(15)
            ->withQueryString();

        return view('estoque.index', compact('pecas'));
    }

    /** O livro de uma peça, da linha mais nova para a mais antiga. */
    public function show(Servico $servico): View
    {
        abort_unless($servico->tipo === TipoServico::Peca, 404);

        return view('estoque.show', [
            'peca' => $servico,
            'movimentacoes' => $servico->movimentacoes()
                ->with(['user', 'ordemServico'])
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function entrada(EntradaDeEstoqueRequest $request, Servico $servico): RedirectResponse
    {
        $this->estoque->entrada($servico, $request->integer('quantidade'), $request->user(), $request->validated('observacao'));

        return back()->with('sucesso', "Entrada de {$request->integer('quantidade')} registrada em {$servico->nome}.");
    }

    public function ajuste(AjusteDeEstoqueRequest $request, Servico $servico): RedirectResponse
    {
        $movimentacao = $this->estoque->ajustarPara($servico, $request->integer('contado'), $request->user(), $request->validated('motivo'));

        return back()->with('sucesso', $movimentacao
            ? "Estoque de {$servico->nome} ajustado para {$request->integer('contado')}."
            : 'A contagem é igual ao estoque do sistema: nada a ajustar.');
    }
}
