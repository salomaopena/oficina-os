<?php

namespace App\Http\Controllers;

use App\Enums\StatusOs;
use App\Http\Requests\OrdemServicoRequest;
use App\Models\Cliente;
use App\Models\Mecanico;
use App\Models\OrdemServico;
use App\Models\Servico;
use App\Models\Veiculo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

    public function create(Request $request): View
    {
        Gate::authorize('create', OrdemServico::class);

        // Vindo da página de um veículo, cliente e carro já chegam escolhidos.
        $veiculo = Veiculo::find($request->integer('veiculo_id'));
        $clienteId = (int) old('cliente_id', $veiculo?->cliente_id);

        return view('ordens.create', [
            'clienteId' => $clienteId,
            'veiculoId' => $veiculo?->id,
            'cliente' => Cliente::with('user')->find($clienteId),
            'veiculos' => Veiculo::with('modelo.marca')
                ->where('cliente_id', $clienteId)
                ->where('ativo', true)
                ->orderBy('placa')
                ->get()
                ->pluck('identificacao', 'id'),
            'mecanicos' => $this->mecanicosDisponiveis(),
        ]);
    }

    public function store(OrdemServicoRequest $request): RedirectResponse
    {
        // O status NÃO vem do formulário: toda ordem nasce pendente.
        // Ordem e equipe gravam juntas, ou nenhuma grava.
        $ordem = DB::transaction(function () use ($request) {
            $ordem = OrdemServico::create([
                ...$request->safe()->except('apoio'),
                'status' => StatusOs::Pendente,
            ]);

            $ordem->apoio()->sync($request->validated('apoio', []));

            return $ordem;
        });

        return redirect()->route('ordens.show', $ordem)->with('sucesso', "OS {$ordem->id} aberta.");
    }

    public function update(OrdemServicoRequest $request, OrdemServico $ordem): RedirectResponse
    {
        DB::transaction(function () use ($request, $ordem) {
            $ordem->update($request->safe()->except('apoio'));

            // sync(): a lista marcada passa a ser a equipe, nem mais nem menos.
            $ordem->apoio()->sync($request->validated('apoio', []));
        });

        return redirect()->route('ordens.show', $ordem)->with('sucesso', 'Ordem atualizada.');
    }

    public function show(OrdemServico $ordem): View
    {
        Gate::authorize('view', $ordem);

        $ordem->load([
            'cliente.user', 'veiculo.modelo.marca', 'itens.servico',
            'mecanico.user', 'mecanico.especialidade', 'apoio.user', 'apoio.especialidade',
        ]);

        return view('ordens.show', [
            'ordem' => $ordem,
            // A lista só é montada para quem pode editar.
            'mecanicos' => Gate::allows('update', $ordem) ? $this->mecanicosDisponiveis() : [],
            'catalogo' => Servico::where('ativo', true)
                ->orderBy('nome')
                ->get()
                ->mapWithKeys(fn (Servico $s) => [$s->id => $s->descricaoParaEscolha()]),
        ]);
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

    /** Mecânicos com conta ativa, no formato [id => nome]. */
    private function mecanicosDisponiveis(): Collection
    {
        return Mecanico::with(['user', 'especialidade'])
            ->whereHas('user', fn (Builder $q) => $q->where('ativo', true))
            ->get()
            ->sortBy('user.name')
            ->mapWithKeys(fn (Mecanico $m) => [$m->id => "{$m->user->name} ({$m->especialidade->nome})"]);
    }
}
