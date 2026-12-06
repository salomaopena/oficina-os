<x-layout titulo="Clientes">
    <x-slot:acoes>
        <a href="{{ route('clientes.create') }}" class="btn btn-primary">
            <i class="fa-solid fa-user-plus me-1"></i> Novo cliente
        </a>
    </x-slot:acoes>

    <div class="d-flex justify-content-end mb-3">
        <x-busca :rota="route('clientes.index')" placeholder="Nome, e-mail ou documento" />
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Telefone</th>
                        <th>CPF/CNPJ</th>
                        <th>Veículos</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clientes as $cliente)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <x-avatar :usuario="$cliente->user" />
                                    <div>
                                        <a href="{{ route('clientes.show', $cliente) }}" class="fw-medium">{{ $cliente->user->name }}</a>
                                        <div class="small text-body-secondary">{{ $cliente->user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $cliente->user->telefone ?? '—' }}</td>
                            <td>{{ $cliente->documento ?? '—' }}</td>
                            <td>{{ $cliente->veiculos_count }}</td>
                            <td class="text-end text-nowrap">
                                @can('update', $cliente)
                                    <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-sm btn-outline-primary"
                                       title="Editar" aria-label="Editar">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                @endcan
                                @can('delete', $cliente)
                                    <x-botao-excluir :rota="route('clientes.destroy', $cliente)"
                                                     :mensagem="'Excluir o cliente ' . $cliente->user->name . '?'" />
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"><x-vazio icone="fa-address-book">Nenhum cliente encontrado.</x-vazio></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $clientes->links() }}</div>
</x-layout>
