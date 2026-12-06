@use('Illuminate\Support\Number')

<x-layout :titulo="$cliente->user->name">
    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">E-mail</dt>
                <dd class="col-sm-9">{{ $cliente->user->email }}</dd>

                <dt class="col-sm-3">Telefone</dt>
                <dd class="col-sm-9">{{ $cliente->user->telefone ?? '—' }}</dd>

                <dt class="col-sm-3">CPF/CNPJ</dt>
                <dd class="col-sm-9">{{ $cliente->documento ?? '—' }}</dd>

                <dt class="col-sm-3">Endereço</dt>
                <dd class="col-sm-9 mb-0">{{ $cliente->user->endereco ?? '—' }}</dd>
            </dl>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            Veículos
            @can('create', App\Models\Veiculo::class)
                <a href="{{ route('veiculos.create', ['cliente_id' => $cliente->getRouteKey()]) }}" class="btn btn-sm btn-primary">
                    <i class="fa-solid fa-plus me-1"></i> Novo veículo
                </a>
            @endcan
        </div>
        <ul class="list-group list-group-flush">
            @forelse ($cliente->veiculos as $veiculo)
                <li class="list-group-item">
                    <a href="{{ route('veiculos.show', $veiculo) }}">{{ $veiculo->descricao }} - {{ $veiculo->placa }}</a>
                </li>
            @empty
                <li class="list-group-item text-body-secondary">Nenhum veículo cadastrado.</li>
            @endforelse
        </ul>
    </div>

    <div class="card mb-3">
        <div class="card-header">Últimas ordens de serviço</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <tbody>
                    @forelse ($ordens as $ordem)
                        <tr>
                            <td><a href="{{ route('ordens.show', $ordem) }}">OS {{ $ordem->id }}</a></td>
                            <td>{{ $ordem->data_entrada->format('d/m/Y') }}</td>
                            <td>{{ $ordem->veiculo->descricao }}</td>
                            <td><x-status-os :status="$ordem->status" /></td>
                            <td class="text-end">{{ Number::currency($ordem->total, in: 'BRL', locale: 'pt_BR') }}</td>
                        </tr>
                    @empty
                        <tr><td class="text-body-secondary">Nenhuma ordem de serviço.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i> Voltar à lista
    </a>
    @can('update', $cliente)
        <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-primary">
            <i class="fa-solid fa-pen me-1"></i> Editar
        </a>
    @endcan
</x-layout>
