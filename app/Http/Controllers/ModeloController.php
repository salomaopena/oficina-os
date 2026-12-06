<?php

namespace App\Http\Controllers;

use App\Http\Requests\ModeloRequest;
use App\Models\Marca;
use App\Models\Modelo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModeloController extends Controller
{
    public function index(Request $request): View
    {
        // O endereço leva os códigos cifrados da marca e do modelo.
        $marcaId = Marca::numeroDoCodigo($request->query('marca_id'));
        $modeloId = Modelo::numeroDoCodigo($request->query('modelo_id'));

        $modelos = Modelo::with('marca')
            ->withCount('veiculos')
            ->when($marcaId, fn (Builder $q, int $id) => $q->where('marca_id', $id))
            ->when($modeloId, fn (Builder $q, int $id) => $q->whereKey($id))
            ->busca($request->query('busca'))
            ->orderBy(Marca::select('nome')->whereColumn('marcas.id', 'modelos.marca_id'))
            ->orderBy('nome')
            ->paginate(10)
            ->withQueryString();

        return view('modelos.index', [
            'modelos' => $modelos,
            'marcas' => $this->marcas(),
            'modelosDaMarca' => $this->modelosDa($marcaId ?? 0),
        ]);
    }

    public function store(ModeloRequest $request): RedirectResponse
    {
        Modelo::create($request->validated());

        return redirect()->route('modelos.index')->with('sucesso', 'Modelo cadastrado.');
    }

    public function update(ModeloRequest $request, Modelo $modelo): RedirectResponse
    {
        $modelo->update($request->validated());

        return redirect()->route('modelos.index')->with('sucesso', 'Modelo atualizado.');
    }

    public function destroy(Modelo $modelo): RedirectResponse
    {
        if ($modelo->veiculos()->exists()) {
            return back()->with('erro', "O modelo {$modelo->nome} é usado por veículos e não pode ser excluído.");
        }

        $modelo->delete();

        return redirect()->route('modelos.index')->with('sucesso', 'Modelo excluído.');
    }

    private function marcas(): Collection
    {
        return Marca::orderBy('nome')->get();
    }

    private function modelosDa(int $marcaId): Collection
    {
        return Modelo::where('marca_id', $marcaId)->orderBy('nome')->get();
    }
}
