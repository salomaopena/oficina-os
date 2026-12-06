<?php

namespace App\Http\Controllers;

use App\Enums\StatusOs;
use App\Models\OrdemServico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrdemServicoController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', OrdemServico::class);

        $ordens = OrdemServico::visivelPara($request->user())
            ->with(['cliente.user', 'veiculo.modelo.marca'])
            ->latest('data_entrada')
            ->latest('id')
            ->get();

        return view('ordens.index', compact('ordens'));
    }

    public function show(OrdemServico $ordem): View
    {
        Gate::authorize('view', $ordem);

        $ordem->load(['cliente.user', 'veiculo.modelo.marca', 'mecanico.user', 'itens.servico']);

        return view('ordens.show', compact('ordem'));
    }

    public function concluir(OrdemServico $ordem): RedirectResponse
    {
        Gate::authorize('concluir', $ordem);

        if (! $ordem->status->podeMudarPara(StatusOs::Concluida)) {
            return back()->with('erro', "Uma ordem com status \"{$ordem->status->rotulo()}\" não pode ser concluída.");
        }

        // Ainda não gravamos: a mudança de status, com histórico, é a aula 47.
        return redirect()
            ->route('ordens.show', $ordem)
            ->with('sucesso', "OS {$ordem->id} concluída! (simulação)");
    }
}
