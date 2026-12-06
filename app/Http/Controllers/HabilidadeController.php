<?php

namespace App\Http\Controllers;

use App\Models\Habilidade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HabilidadeController extends Controller
{
    public function index(): View
    {
        return view('competencias.lista', [
            'titulo' => 'Habilidades',
            'rota' => 'habilidades',
            'itens' => Habilidade::withCount('mecanicos')->orderBy('nome')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Habilidade::create($request->validate([
            'nome' => ['required', 'string', 'max:100', 'unique:habilidades,nome'],
        ]));

        return back()->with('sucesso', 'Habilidade cadastrada.');
    }

    public function destroy(Habilidade $habilidade): RedirectResponse
    {
        // A tabela do meio tem cascadeOnDelete: as ligações somem junto.
        $habilidade->delete();

        return back()->with('sucesso', 'Habilidade excluída.');
    }
}
