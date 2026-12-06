<?php

namespace App\Http\Controllers;

use App\Models\Especialidade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EspecialidadeController extends Controller
{
    public function index(): View
    {
        return view('competencias.lista', [
            'titulo' => 'Especialidades',
            'rota' => 'especialidades',
            'itens' => Especialidade::withCount('mecanicos')->orderBy('nome')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Especialidade::create($request->validate([
            'nome' => ['required', 'string', 'max:60', 'unique:especialidades,nome'],
        ]));

        return back()->with('sucesso', 'Especialidade cadastrada.');
    }

    public function destroy(Especialidade $especialidade): RedirectResponse
    {
        // Conta também os mecânicos da lixeira: a chave estrangeira não perdoa.
        if ($especialidade->mecanicos()->withTrashed()->exists()) {
            return back()->with('erro', 'Há mecânicos com esta especialidade.');
        }

        $especialidade->delete();

        return back()->with('sucesso', 'Especialidade excluída.');
    }
}
