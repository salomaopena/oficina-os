<x-layout titulo="Veículos">
    @can('create', App\Models\Veiculo::class)
        <x-slot:acoes>
            <a href="{{ route('veiculos.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus me-1"></i> Novo veículo
            </a>
        </x-slot:acoes>
    @endcan

    <div class="d-flex justify-content-end mb-3">
        <x-busca :rota="route('veiculos.index')" placeholder="Placa ou modelo" />
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>Placa</th>
                        <th>Veículo</th>
                        <th>Cliente</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($veiculos as $veiculo)
                        <tr>
                            <td><x-foto-veiculo :veiculo="$veiculo" class="miniatura" /></td>
                            <td>
                                <a href="{{ route('veiculos.show', $veiculo) }}"><x-placa :placa="$veiculo->placa" /></a>
                                @unless ($veiculo->ativo)
                                    <span class="badge text-bg-secondary">inativo</span>
                                @endunless
                            </td>
                            <td>{{ $veiculo->descricao }} {{ $veiculo->ano }}</td>
                            <td>{{ $veiculo->cliente->user->name }}</td>
                            <td class="text-end text-nowrap">
                                @can('update', $veiculo)
                                    <a href="{{ route('veiculos.edit', $veiculo) }}" class="btn btn-sm btn-outline-primary"
                                       title="Editar" aria-label="Editar">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                @endcan
                                @can('delete', $veiculo)
                                    <x-botao-excluir :rota="route('veiculos.destroy', $veiculo)"
                                                     :mensagem="'Excluir o veículo ' . $veiculo->placa . '?'" />
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"><x-vazio icone="fa-car">Nenhum veículo encontrado.</x-vazio></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $veiculos->links() }}</div>
</x-layout>
