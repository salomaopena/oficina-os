<?php

namespace App\Http\Controllers;

use App\Enums\StatusOs;
use App\Http\Requests\VeiculoRequest;
use App\Models\Cliente;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\Veiculo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VeiculoController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Veiculo::class);

        $veiculos = Veiculo::visivelPara($request->user())
            ->with(['modelo.marca', 'cliente.user'])
            ->busca($request->query('busca'))
            ->orderBy('placa')
            ->paginate(10)
            ->withQueryString();

        return view('veiculos.index', compact('veiculos'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Veiculo::class);

        // Vindo da página do cliente, ele já chega escolhido.
        $veiculo = new Veiculo(['cliente_id' => $request->integer('cliente_id') ?: null, 'ativo' => true]);

        return view('veiculos.create', $this->dadosDoFormulario($veiculo, null));
    }

    public function store(VeiculoRequest $request): RedirectResponse
    {
        $dados = $request->safe()->except(['marca_id', 'foto']);

        if ($request->hasFile('foto')) {
            // Grava em storage/app/public/veiculos com um nome aleatório e devolve o caminho.
            $dados['foto'] = $request->file('foto')->store('veiculos', 'public');
        }

        $veiculo = Veiculo::create($dados);

        return redirect()->route('veiculos.show', $veiculo)->with('sucesso', 'Veículo cadastrado.');
    }

    public function show(Veiculo $veiculo): View
    {
        Gate::authorize('view', $veiculo);

        $veiculo->load(['modelo.marca', 'cliente.user']);

        // Mesmo dentro do veículo, a lista de ordens respeita quem está olhando.
        $ordens = $veiculo->ordens()
            ->visivelPara(auth()->user())
            ->latest('data_entrada')
            ->get();

        return view('veiculos.show', compact('veiculo', 'ordens'));
    }

    public function edit(Veiculo $veiculo): View
    {
        Gate::authorize('update', $veiculo);

        $veiculo->load('modelo');

        return view('veiculos.edit', $this->dadosDoFormulario($veiculo, $veiculo->modelo->marca_id));
    }

    public function update(VeiculoRequest $request, Veiculo $veiculo): RedirectResponse
    {
        $dados = $request->safe()->except(['marca_id', 'foto']);
        $fotoAntiga = null;

        if ($request->hasFile('foto')) {
            $fotoAntiga = $veiculo->foto;
            $dados['foto'] = $request->file('foto')->store('veiculos', 'public');
        }

        $veiculo->update($dados);

        // Só apagamos a antiga depois que a nova está salva.
        if ($fotoAntiga) {
            Storage::disk('public')->delete($fotoAntiga);
        }

        return redirect()->route('veiculos.show', $veiculo)->with('sucesso', 'Veículo atualizado.');
    }

    public function destroy(Veiculo $veiculo): RedirectResponse
    {
        Gate::authorize('delete', $veiculo);

        if ($veiculo->ordens()->whereIn('status', [StatusOs::Pendente, StatusOs::EmAndamento])->exists()) {
            return back()->with('erro', 'Este veículo tem ordem de serviço em aberto.');
        }

        // A foto fica: o veículo pode voltar da lixeira.
        $veiculo->delete();

        return redirect()->route('veiculos.index')->with('sucesso', 'Veículo excluído.');
    }

    /** O que os formulários de criar e editar precisam. */
    private function dadosDoFormulario(Veiculo $veiculo, ?int $marcaAtual): array
    {
        // old() vale mais: depois de um erro de validação, mantemos a escolha do usuário.
        $marcaId = (int) old('marca_id', $marcaAtual);

        return [
            'veiculo' => $veiculo,
            'marcaId' => $marcaId,
            // Só o escolhido: os outros a caixa de pesquisa busca conforme se digita.
            'cliente' => Cliente::with('user')->find((int) old('cliente_id', $veiculo->cliente_id)),
            'marcas' => Marca::orderBy('nome')->pluck('nome', 'id'),
            'modelos' => Modelo::where('marca_id', $marcaId)->orderBy('nome')->pluck('nome', 'id'),
        ];
    }
}
