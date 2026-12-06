<?php

namespace App\Http\Controllers;

use App\Http\Requests\ItemOsRequest;
use App\Models\ItemOs;
use App\Models\OrdemServico;
use App\Models\Servico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ItemOsController extends Controller
{
    public function store(ItemOsRequest $request, OrdemServico $ordem): RedirectResponse
    {
        $servico = Servico::findOrFail($request->validated('servico_id'));

        // Mesmo item pelo mesmo preço? Somamos a quantidade em vez de repetir a linha.
        $item = $ordem->itens()->firstOrNew([
            'servico_id' => $servico->id,
            // O preço vem do catálogo (nunca do formulário) e fica congelado no item.
            'preco_unitario' => $servico->preco,
        ]);

        $item->quantidade = ($item->exists ? $item->quantidade : 0) + $request->integer('quantidade');
        $item->save();

        return back()->with('sucesso', "{$servico->nome} adicionado à ordem.");
    }

    public function destroy(OrdemServico $ordem, ItemOs $item): RedirectResponse
    {
        Gate::authorize('gerenciarItens', $ordem);

        // Sem isto, bastaria trocar o número no endereço para apagar item de OUTRA ordem.
        abort_unless($item->ordem_servico_id === $ordem->id, 404);

        $item->delete();

        return back()->with('sucesso', 'Item removido.');
    }
}
