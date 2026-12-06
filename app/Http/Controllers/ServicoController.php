<?php

namespace App\Http\Controllers;

use App\Enums\TipoServico;
use App\Http\Requests\ServicoRequest;
use App\Models\Servico;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServicoController extends Controller
{
    public function index(Request $request): View
    {
        $servicos = Servico::busca($request->query('busca'))
            ->when(TipoServico::tryFrom((string) $request->query('tipo')),
                fn (Builder $q, TipoServico $tipo) => $q->where('tipo', $tipo))
            ->orderBy('nome')
            ->paginate(10)
            ->withQueryString();

        return view('servicos.index', compact('servicos'));
    }

    public function create(): View
    {
        return view('servicos.create', [
            'servico' => new Servico(['tipo' => TipoServico::Servico, 'ativo' => true]),
        ]);
    }

    public function store(ServicoRequest $request): RedirectResponse
    {
        Servico::create($request->validated());

        return redirect()->route('servicos.index')->with('sucesso', 'Item cadastrado.');
    }

    public function edit(Servico $servico): View
    {
        return view('servicos.edit', compact('servico'));
    }

    public function update(ServicoRequest $request, Servico $servico): RedirectResponse
    {
        // Mudar o preço aqui NÃO muda ordens antigas: o item guarda o preço da época.
        // O estoque não se edita aqui: só pela tela de Estoque, que anota cada mudança.
        $servico->update($request->safe()->except('estoque'));

        return redirect()->route('servicos.index')->with('sucesso', 'Item atualizado.');
    }

    public function destroy(Servico $servico): RedirectResponse
    {
        $servico->delete();

        return redirect()->route('servicos.index')->with('sucesso', 'Item excluído.');
    }
}
