@use('App\Enums\StatusOs')
@use('App\Models\Mecanico')

<x-layout titulo="Ordens de serviço">
    @can('create', App\Models\OrdemServico::class)
        <x-slot:acoes>
            <a href="{{ route('ordens.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus me-1"></i> Abrir ordem
            </a>
        </x-slot:acoes>
    @endcan

    <x-alertas-de-validacao />

    {{-- Abas por status: cada uma mantém os outros filtros. --}}
    <ul class="nav nav-pills mb-3 gap-1">
        <li class="nav-item">
            <a href="{{ route('ordens.index', request()->except('status', 'page')) }}"
               @class(['nav-link', 'active' => ! request('status')])>
                Todas <span class="badge bg-body-secondary text-body">{{ $contagem->sum() }}</span>
            </a>
        </li>
        @foreach (StatusOs::cases() as $status)
            <li class="nav-item">
                <a href="{{ route('ordens.index', [...request()->except('page'), 'status' => $status->value]) }}"
                   @class(['nav-link', 'active' => request('status') === $status->value])>
                    {{ $status->rotulo() }} <span class="badge bg-body-secondary text-body">{{ $contagem->get($status->value, 0) }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('ordens.index') }}" class="row g-2 align-items-end" role="search">
                @if (request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif

                <div class="col-md-4">
                    <label for="busca" class="form-label">Número, placa ou cliente</label>
                    <input type="search" id="busca" name="busca" value="{{ request('busca') }}" class="form-control">
                </div>

                @if ($mecanicos->isNotEmpty())
                    <div class="col-md-3">
                        <label for="mecanico_id" class="form-label">Mecânico</label>
                        <select id="mecanico_id" name="mecanico_id" class="form-select">
                            <option value="">Todos</option>
                            @foreach ($mecanicos as $id => $nome)
                                <option value="{{ Mecanico::codigoDe($id) }}" @selected(request('mecanico_id') === Mecanico::codigoDe($id))>{{ $nome }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="col-6 col-md">
                    <label for="de" class="form-label">Entrada de</label>
                    <input type="date" id="de" name="de" value="{{ request('de') }}" class="form-control">
                </div>
                <div class="col-6 col-md">
                    <label for="ate" class="form-label">até</label>
                    <input type="date" id="ate" name="ate" value="{{ request('ate') }}" class="form-control">
                </div>

                <div class="col-md-auto">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="fa-solid fa-filter me-1"></i> Filtrar
                    </button>
                    <a href="{{ route('ordens.index') }}" class="btn btn-link">Limpar</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>OS</th>
                        <th>Entrada</th>
                        <th>Cliente</th>
                        <th>Veículo</th>
                        <th>Mecânicos</th>
                        <th>Status</th>
                        @if (auth()->user()->ehDaEquipe())
                            <th>Pagamento</th>
                        @endif
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ordens as $ordem)
                        <tr>
                            <td><a href="{{ route('ordens.show', $ordem) }}" class="fw-semibold">#{{ $ordem->id }}</a></td>
                            <td>{{ $ordem->data_entrada->format('d/m/Y') }}</td>
                            <td>{{ $ordem->cliente->user->name }}</td>
                            <td>
                                <x-placa :placa="$ordem->veiculo->placa" />
                                <div class="small text-body-secondary mt-1">{{ $ordem->veiculo->descricao }}</div>
                            </td>
                            <td>
                                <x-avatar :usuario="$ordem->mecanico->user" class="me-1" />
                                {{ $ordem->mecanico->user->name }}
                                @if ($ordem->apoio->isNotEmpty())
                                    {{-- A lista completa fica no title: passe o mouse. --}}
                                    <span class="badge text-bg-light border" title="Apoio: {{ $ordem->apoio->pluck('user.name')->implode(', ') }}">
                                        +{{ $ordem->apoio->count() }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-nowrap"><x-status-os :status="$ordem->status" /></td>
                            @if (auth()->user()->ehDaEquipe())
                                <td class="text-nowrap">
                                    @if ($ordem->status === StatusOs::Cancelada)
                                        —
                                    @else
                                        <x-situacao-pagamento :situacao="$ordem->situacaoDoPagamento()" />
                                    @endif
                                </td>
                            @endif
                            <td class="text-end text-nowrap fw-medium"><x-moeda :valor="$ordem->total" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8"><x-vazio icone="fa-clipboard-list">Nenhuma ordem de serviço encontrada.</x-vazio></td>
                        </tr>
                    @endforelse
                </tbody>
                @can('ver-faturamento')
                    <tfoot>
                        <tr>
                            <th colspan="6" class="text-end">Soma de todas as ordens filtradas</th>
                            <th class="text-end"><x-moeda :valor="$soma" /></th>
                        </tr>
                    </tfoot>
                @endcan
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $ordens->links() }}</div>
</x-layout>
