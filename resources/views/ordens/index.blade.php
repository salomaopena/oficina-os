@use('Illuminate\Support\Number')

<x-layout titulo="Ordens de serviço">
    @can('create', App\Models\OrdemServico::class)
        <div class="mb-3">
            <a href="{{ route('ordens.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus me-1"></i> Abrir ordem
            </a>
        </div>
    @endcan

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>OS</th>
                        <th>Entrada</th>
                        <th>Cliente</th>
                        <th>Veículo</th>
                        <th>Status</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ordens as $ordem)
                        <tr>
                            <td><a href="{{ route('ordens.show', $ordem) }}">{{ $ordem->id }}</a></td>
                            <td>{{ $ordem->data_entrada->format('d/m/Y') }}</td>
                            <td>{{ $ordem->cliente->user->name }}</td>
                            <td>{{ $ordem->veiculo->descricao }}</td>
                            <td><x-status-os :status="$ordem->status" /></td>
                            <td class="text-end">{{ Number::currency($ordem->total, in: 'BRL', locale: 'pt_BR') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-body-secondary">Nenhuma ordem de serviço cadastrada.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layout>
