<?php

namespace App\Http\Controllers;

use App\Http\Requests\MarcaRequest;
use App\Models\Marca;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarcaController extends Controller
{
    public function index(Request $request): View
    {
        $marcas = Marca::busca($request->query('busca'))
            ->withCount('modelos')
            ->orderBy('nome')
            ->paginate(10)
            ->withQueryString(); // a busca continua na página 2

        return view('marcas.index', compact('marcas'));
    }

    public function store(MarcaRequest $request): RedirectResponse
    {
        // Se chegou aqui, os dados já passaram pela validação.
        Marca::create($request->validated());

        return redirect()->route('marcas.index')->with('sucesso', 'Marca cadastrada.');
    }

    public function update(MarcaRequest $request, Marca $marca): RedirectResponse
    {
        $marca->update($request->validated());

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
