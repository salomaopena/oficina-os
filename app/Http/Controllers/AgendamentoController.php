<?php

namespace App\Http\Controllers;

use App\Agenda\Agenda;
use App\Agenda\Horarios;
use App\Http\Requests\AgendamentoRequest;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\Veiculo;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class AgendamentoController extends Controller
{
    public function __construct(private Agenda $agenda) {}

    /** O dia: cada horário de início, quem está marcado e quantas vagas sobram. */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Agendamento::class);

        $dia = $this->diaDaTela($request->query('dia'));
        $marcados = Agendamento::noDia($dia)
            ->with(['cliente.user', 'veiculo.modelo.marca', 'ordemServico'])
            ->orderBy('inicio')
            ->get();

        // As vagas se contam com quem AINDA vai chegar (agendado), lido do próprio dia: uma consulta só.
        $ocupando = $marcados->filter(fn (Agendamento $a) => $a->status->ocupaVaga());
        $vagas = (int) config('oficina.agenda.vagas');

        $horarios = Horarios::inicios($dia)->map(function (CarbonImmutable $inicio) use ($marcados, $ocupando, $vagas) {
            $fim = Horarios::fim($inicio);
            $passo = (int) config('oficina.agenda.passo');
            $pior = 0;

            for ($momento = $inicio; $momento < $fim; $momento = $momento->addMinutes($passo)) {
                $pior = max($pior, $ocupando->filter(fn ($a) => $a->inicio <= $momento && $a->fim > $momento)->count());
            }

            return [
                'inicio' => $inicio,
                'livres' => max($vagas - $pior, 0),
                'marcados' => $marcados->filter(fn (Agendamento $a) => $a->inicio->equalTo($inicio)),
            ];
        });

        return view('agenda.index', [
            'dia' => $dia,
            'fechado' => Horarios::expediente($dia) === null,
            'horarios' => $horarios,
            'vagas' => $vagas,
            'expediente' => Horarios::expediente($dia),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Agendamento::class);

        // Vindo da página de um veículo, cliente e carro já chegam escolhidos.
        $veiculo = Veiculo::find(Veiculo::numeroDoCodigo($request->query('veiculo_id')));
        $clienteId = (int) old('cliente_id', $veiculo?->cliente_id);
        $dia = $this->diaDaTela(old('dia', $request->query('dia')));

        return view('agenda.create', [
            'clienteId' => $clienteId,
            'veiculoId' => $veiculo?->id,
            'cliente' => Cliente::with('user')->find($clienteId),
            'veiculos' => Veiculo::with('modelo.marca')
                ->where('cliente_id', $clienteId)
                ->where('ativo', true)
                ->orderBy('placa')
                ->get()
                ->pluck('identificacao', 'id'),
            'dia' => $dia,
            // Todos os horários em que a oficina marca; os lotados a Agenda recusa com o motivo.
            'horas' => Horarios::inicios(CarbonImmutable::parse('next monday'))->mapWithKeys(fn ($h) => [$h->format('H:i') => $h->format('H:i')]),
        ]);
    }

    public function store(AgendamentoRequest $request): RedirectResponse
    {
        $agendamento = $this->agenda->marcar(
            Cliente::findOrFail($request->integer('cliente_id')),
            Veiculo::findOrFail($request->integer('veiculo_id')),
            $request->inicio(),
            $request->validated('motivo'),
            $request->user(),
        );

        return redirect()
            ->route('agenda.index', ['dia' => $agendamento->inicio->toDateString()])
            ->with('sucesso', 'Horário marcado para '.$agendamento->inicio->format('d/m \à\s H:i').'.');
    }

    /** Qualquer coisa que não seja uma data válida volta para hoje: o endereço não pode quebrar a tela. */
    private function diaDaTela(mixed $valor): CarbonImmutable
    {
        try {
            $dia = CarbonImmutable::createFromFormat('!Y-m-d', (string) $valor);

            // "2026-13-45" o Carbon aceita e empurra para 2027: só vale a data que volta igual.
            return $dia->format('Y-m-d') === $valor ? $dia : CarbonImmutable::today();
        } catch (Throwable) {
            return CarbonImmutable::today();
        }
    }
}
