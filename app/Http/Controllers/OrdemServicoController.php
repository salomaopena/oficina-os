<?php

namespace App\Http\Controllers;

use App\Support\OrdensDeExemplo;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrdemServicoController extends Controller
{
    public function index(): View
    {
        return view('ordens.index', [
            'ordens' => OrdensDeExemplo::todas(),
        ]);
    }

    public function show(int $numero): View
    {
        $ordem = OrdensDeExemplo::encontrar($numero);

        abort_if($ordem === null, 404);

        return view('ordens.show', compact('ordem'));
    }

    public function concluir(int $numero): RedirectResponse
    {
        $ordem = OrdensDeExemplo::encontrar($numero);

        abort_if($ordem === null, 404);

        if ($ordem['status'] === 'concluido') {
            return back()->with('erro', "A OS {$numero} já está concluída.");
        }

        // Ainda não gravamos nada: o banco de dados entra no módulo 3.
        return redirect()
            ->route('ordens.show', $numero)
            ->with('sucesso', "OS {$numero} concluída! (simulação)");
    }
}
