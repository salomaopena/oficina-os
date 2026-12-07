<x-layout titulo="Agenda" :subtitulo="$dia->translatedFormat('l, d \d\e F \d\e Y')">
    @can('create', App\Models\Agendamento::class)
        <x-slot:acoes>
            <a href="{{ route('agenda.create', ['dia' => $dia->isPast() && ! $dia->isToday() ? null : $dia->toDateString()]) }}" class="btn btn-primary">
                <i class="fa-solid fa-calendar-plus me-1"></i> Marcar horário
            </a>
        </x-slot:acoes>
    @endcan

    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <a href="{{ route('agenda.index', ['dia' => $dia->subDay()->toDateString()]) }}" class="btn btn-outline-secondary" aria-label="Dia anterior">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
        <a href="{{ route('agenda.index') }}" class="btn btn-outline-secondary @if ($dia->isToday()) active @endif">Hoje</a>
        <a href="{{ route('agenda.index', ['dia' => $dia->addDay()->toDateString()]) }}" class="btn btn-outline-secondary" aria-label="Próximo dia">
            <i class="fa-solid fa-chevron-right"></i>
        </a>

        <form method="GET" action="{{ route('agenda.index') }}" class="d-flex gap-2 ms-md-2">
            <input type="date" name="dia" value="{{ $dia->toDateString() }}" class="form-control" aria-label="Ir para o dia">
            <button type="submit" class="btn btn-outline-primary">Ir</button>
        </form>

        @unless ($fechado)
            <span class="text-body-secondary ms-md-auto">
                Expediente {{ $expediente[0]->format('H:i') }}–{{ $expediente[1]->format('H:i') }} · {{ $vagas }} {{ Str::plural('vaga', $vagas) }} por horário
            </span>
        @endunless
    </div>

    @if ($fechado)
        <div class="card">
            <div class="card-body">
                <x-vazio icone="fa-door-closed">A oficina não atende neste dia.</x-vazio>
            </div>
        </div>
    @else
        <div class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="text-nowrap">Horário</th>
                            <th class="text-nowrap">Vagas</th>
                            <th>Marcados</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($horarios as $horario)
                            <tr>
                                <td class="fw-semibold">{{ $horario['inicio']->format('H:i') }}</td>
                                <td>
                                    @if ($horario['livres'] === 0)
                                        <span class="badge rounded-pill border bg-danger-subtle text-danger-emphasis border-danger-subtle">Lotado</span>
                                    @else
                                        <span class="text-body-secondary text-nowrap">{{ $horario['livres'] }}/{{ $vagas }}<span class="d-none d-md-inline"> livres</span></span>
                                    @endif
                                </td>
                                <td>
                                    @forelse ($horario['marcados'] as $agendamento)
                                        <div class="d-flex flex-wrap align-items-center gap-2 py-1">
                                            <x-placa :placa="$agendamento->veiculo->placa" />
                                            <span class="text-break">{{ $agendamento->cliente->user->name }}</span>
                                            <span class="text-body-secondary">· {{ $agendamento->veiculo->descricao }} · {{ $agendamento->motivo }}</span>
                                            <x-status-agendamento :status="$agendamento->status" />

                                            @can('encerrar', $agendamento)
                                                <div class="ms-md-auto d-flex flex-wrap gap-1">
                                                    @can('create', App\Models\OrdemServico::class)
                                                        <a href="{{ route('ordens.create', ['agendamento' => $agendamento->getRouteKey()]) }}" class="btn btn-sm btn-success">
                                                            <i class="fa-solid fa-clipboard-check me-1"></i> Chegou
                                                        </a>
                                                    @endcan
                                                    <form method="POST" action="{{ route('agenda.status', $agendamento) }}" data-confirmar="Marcar que o cliente faltou?">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="status" value="faltou">
                                                        <button type="submit" class="btn btn-sm btn-outline-warning">Faltou</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('agenda.status', $agendamento) }}" data-confirmar="Cancelar este horário?">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="status" value="cancelado">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Cancelar</button>
                                                    </form>
                                                </div>
                                            @elseif ($agendamento->ordemServico)
                                                <a href="{{ route('ordens.show', $agendamento->ordemServico) }}" class="ms-auto small">OS {{ $agendamento->ordemServico->id }}</a>
                                            @endcan
                                        </div>
                                    @empty
                                        <span class="text-body-secondary">—</span>
                                    @endforelse
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-layout>
