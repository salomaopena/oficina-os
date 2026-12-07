<?php

namespace App\Http\Controllers;

use App\Agenda\Agenda;
use App\Enums\Permissao;
use App\Enums\StatusOs;
use App\Exceptions\RegraDaOficina;
use App\Http\Requests\FiltroOrdensRequest;
use App\Http\Requests\OrdemServicoRequest;
use App\Models\Agendamento;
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
    public function index(FiltroOrdensRequest $request): View
    {
        $usuario = $request->user();
        $filtros = $request->filtros();

        // Sempre partindo do que a pessoa PODE ver. Os filtros só diminuem.
        $base = fn (array $filtros) => OrdemServico::visivelPara($usuario)->filtrar($filtros);

        $ordens = $base($filtros)
            ->with(['cliente.user', 'veiculo.modelo.marca', 'mecanico.user', 'apoio.user'])
            ->withSum('pagamentos', 'valor')
            ->latest('data_entrada')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('ordens.index', [
            'ordens' => $ordens,
            // Quantas há em cada status, considerando os OUTROS filtros.
            'contagem' => $base([...$filtros, 'status' => null])
                ->toBase()
                ->selectRaw('status, count(*) as quantidade')
                ->groupBy('status')
                ->pluck('quantidade', 'status'),
            'soma' => $usuario->can('ver-faturamento') ? $base($filtros)->sum('total') : null,
            'mecanicos' => $usuario->ehDaEquipe() || $usuario->pode(Permissao::OrdensCriar) ? $this->mecanicosDisponiveis() : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', OrdemServico::class);

        // Vindo da agenda ("o cliente chegou"), tudo já vem do horário marcado.
        $agendamento = Agendamento::ocupando()->with('veiculo')->find(Agendamento::numeroDoCodigo(old('agendamento', $request->query('agendamento'))));

        // Vindo da página de um veículo, cliente e carro já chegam escolhidos.
        $veiculo = $agendamento?->veiculo ?? Veiculo::find(Veiculo::numeroDoCodigo($request->query('veiculo_id')));
        $clienteId = (int) old('cliente_id', $veiculo?->cliente_id);

        return view('ordens.create', [
            'agendamento' => $agendamento,
            'relato' => $agendamento?->motivo,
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

    public function store(OrdemServicoRequest $request, Agenda $agenda): RedirectResponse
    {
        // O status NÃO vem do formulário: toda ordem nasce pendente.
        // Ordem e equipe gravam juntas, ou nenhuma grava.
        $ordem = DB::transaction(function () use ($request, $agenda) {
            $ordem = OrdemServico::create([
                ...$request->safe()->except('apoio', 'agendamento'),
                'status' => StatusOs::Pendente,
            ]);

            $ordem->apoio()->sync($request->validated('apoio', []));

            // Veio de um horário marcado: o cliente "compareceu", e a visita fica ligada à ordem.
            $agendamento = Agendamento::find(Agendamento::numeroDoCodigo($request->validated('agendamento')));

            if ($request->filled('agendamento') && $agendamento === null) {
                throw new RegraDaOficina('Esse horário marcado não existe mais.');
            }

            if ($agendamento) {
                $agenda->darBaixaPelaOrdem($agendamento, $ordem->id, $ordem->cliente, $ordem->veiculo);
            }

            $ordem->registrarHistorico(null, StatusOs::Pendente, $request->user(), $agendamento ? 'Ordem aberta a partir do horário de '.$agendamento->inicio->format('d/m H:i') : 'Ordem aberta');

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
            'cliente.user', 'veiculo.modelo.marca', 'itens.servico', 'itens.mecanico.user', 'historico.user', 'pagamentos.recebidoPor', 'fotos.enviadaPor', 'orcamentoAtual.enviadoPor', 'avaliacao',
            'mecanico.user', 'mecanico.especialidade', 'apoio.user', 'apoio.especialidade',
        ]);

        return view('ordens.show', [
            'ordem' => $ordem,
            // A lista só é montada para quem pode editar.
            'mecanicos' => Gate::allows('update', $ordem) ? $this->mecanicosDisponiveis() : [],
            // Quem pode executar um serviço desta ordem: a equipe dela.
            'equipe' => $ordem->equipe()->mapWithKeys(fn (Mecanico $m) => [$m->id => "{$m->user->name} ({$m->especialidade->nome})"]),
            'catalogo' => Servico::where('ativo', true)
                ->orderBy('nome')
                ->get()
                ->mapWithKeys(fn (Servico $s) => [$s->id => $s->descricaoParaEscolha()]),
        ]);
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
