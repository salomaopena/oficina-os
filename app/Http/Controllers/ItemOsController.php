<?php

namespace App\Http\Controllers;

use App\Http\Requests\ItemOsRequest;
use App\Models\ItemOs;
use App\Models\OrdemServico;
use App\Ordens\ItensDaOrdem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ItemOsController extends Controller
{
    // O Laravel cria o ItensDaOrdem e entrega pronto: é a injeção de dependência.
    public function __construct(private ItensDaOrdem $itens) {}

    public function store(ItemOsRequest $request, OrdemServico $ordem): RedirectResponse
    {
        $item = $this->itens->adicionar($ordem, $request->integer('servico_id'), $request->integer('quantidade'), $request->integer('mecanico_id') ?: null, $request->user());

        return back()->with('sucesso', "{$item->servico->nome} adicionado à ordem.");
    }

    public function destroy(OrdemServico $ordem, ItemOs $item): RedirectResponse
    {
        Gate::authorize('gerenciarItens', $ordem);

        // Sem isto, bastaria trocar o número no endereço para apagar item de OUTRA ordem.
        abort_unless($item->ordem_servico_id === $ordem->id, 404);

        $this->itens->remover($ordem, $item, request()->user());

        return back()->with('sucesso', 'Item removido.');
    }
}
