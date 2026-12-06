@use('Illuminate\Support\Number')

<x-layout :titulo="$veiculo->descricao . ' - ' . $veiculo->placa">
    <div class="row g-3 mb-3">
        <div class="col-lg-5">
            <x-foto-veiculo :veiculo="$veiculo" class="foto-grande" />
        </div>

        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Cliente</dt>
                        <dd class="col-sm-8">{{ $veiculo->cliente->user->name }}</dd>

                        <dt class="col-sm-4">Placa</dt>
                        <dd class="col-sm-8">{{ $veiculo->placa }}</dd>

                        <dt class="col-sm-4">Ano</dt>
                        <dd class="col-sm-8">{{ $veiculo->ano ?? '—' }}</dd>

                        <dt class="col-sm-4">Quilometragem</dt>
                        <dd class="col-sm-8">{{ Number::format($veiculo->km_atual, locale: 'pt_BR') }} km</dd>

                        <dt class="col-sm-4">Situação</dt>
                        <dd class="col-sm-8 mb-0">{{ $veiculo->ativo ? 'Ativo' : 'Inativo' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            Ordens de serviço
            @can('create', App\Models\OrdemServico::class)
                @if ($veiculo->ativo && ! $veiculo->trashed())
                    <a href="{{ route('ordens.create', ['veiculo_id' => $veiculo->getRouteKey()]) }}" class="btn btn-sm btn-primary">
                        <i class="fa-solid fa-plus me-1"></i> Abrir ordem
                    </a>
                @endif
            @endcan
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <tbody>
                    @forelse ($ordens as $ordem)
                        <tr>
                            <td><a href="{{ route('ordens.show', $ordem) }}">OS {{ $ordem->id }}</a></td>
                            <td>{{ $ordem->data_entrada->format('d/m/Y') }}</td>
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

    <a href="{{ route('veiculos.index') }}" class="btn btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i> Voltar à lista
    </a>
    @can('update', $veiculo)
        <a href="{{ route('veiculos.edit', $veiculo) }}" class="btn btn-primary">
            <i class="fa-solid fa-pen me-1"></i> Editar
        </a>
    @endcan
</x-layout>
