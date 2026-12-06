<?php

namespace App\Http\Controllers;

use App\Models\OrdemServico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AnotacaoController extends Controller
{
    public function __invoke(Request $request, OrdemServico $ordem): RedirectResponse
    {
        Gate::authorize('anotar', $ordem);

        $dados = $request->validate(
            ['anotacao' => ['required', 'string', 'max:255']],
            attributes: ['anotacao' => 'anotação'],
        );

        // Anotação é um registro de histórico em que o status não muda.
        $ordem->registrarHistorico($ordem->status, $ordem->status, $request->user(), $dados['anotacao']);

        return back()->with('sucesso', 'Anotação registrada.');
    }
}
