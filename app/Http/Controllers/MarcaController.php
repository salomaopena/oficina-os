<?php

namespace App\Http\Controllers;

use App\Models\Marca;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MarcaController extends Controller
{
    public function index(): View
    {
        return view('marcas.index', [
            'marcas' => Marca::withCount('modelos')->orderBy('nome')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:50', 'unique:marcas,nome'],
        ]);

        Marca::create($dados);

        return redirect()->route('marcas.index')->with('sucesso', 'Marca cadastrada.');
    }

    public function update(Request $request, Marca $marca): RedirectResponse
    {
        $dados = $request->validate([
            // ignore(): a própria marca não conta como "nome repetido".
            'nome' => ['required', 'string', 'max:50', Rule::unique('marcas', 'nome')->ignore($marca)],
        ]);

        $marca->update($dados);

        return redirect()->route('marcas.index')->with('sucesso', 'Marca atualizada.');
    }

    public function destroy(Marca $marca): RedirectResponse
    {
        if ($marca->modelos()->exists()) {
            return back()->with('erro', "A marca {$marca->nome} tem modelos. Exclua os modelos primeiro.");
        }

        $marca->delete();

        return redirect()->route('marcas.index')->with('sucesso', 'Marca excluída.');
    }
}
