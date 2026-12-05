<?php

namespace App\Http\Controllers;

use App\Enums\StatusOs;
use App\Models\OrdemServico;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrdemServicoController extends Controller
{
    public function index(): View
    {
        $ordens = OrdemServico::with(['cliente.user', 'veiculo.modelo.marca'])
            ->latest('data_entrada')
            ->latest('id')
            ->get();

        return view('ordens.index', compact('ordens'));
    }

    public function show(OrdemServico $ordem): View
    {
        $ordem->load(['cliente.user', 'veiculo.modelo.marca', 'mecanico.user', 'itens.servico']);

        return view('ordens.show', compact('ordem'));
    }

    public function concluir(OrdemServico $ordem): RedirectResponse
    {
        if ($ordem->status === StatusOs::Concluida) {
            return back()->with('erro', "A OS {$ordem->id} já está concluída.");
        }

        // Ainda não gravamos: a mudança de status, com histórico, é a aula 47.
        return redirect()
            ->route('ordens.show', $ordem)
            ->with('sucesso', "OS {$ordem->id} concluída! (simulação)");
    }
}
