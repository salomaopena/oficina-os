<x-layout titulo="Marcas">
    <x-slot:acoes>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-marca"
                data-acao="{{ route('marcas.store') }}" data-titulo="Nova marca"
                data-valores="{{ json_encode(['nome' => '']) }}">
            <i class="fa-solid fa-plus me-1"></i> Nova marca
        </button>
    </x-slot:acoes>

    <div class="d-flex justify-content-end mb-3">
        <x-busca :rota="route('marcas.index')" placeholder="Nome da marca" />
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Modelos</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($marcas as $marca)
                        <tr>
                            <td>{{ $marca->nome }}</td>
                            <td>{{ $marca->modelos_count }}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary" title="Editar" aria-label="Editar"
                                        data-bs-toggle="modal" data-bs-target="#modal-marca"
                                        data-acao="{{ route('marcas.update', $marca) }}" data-metodo="PUT"
                                        data-titulo="Editar marca" data-valores="{{ json_encode($marca->only('nome')) }}">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <x-botao-excluir :rota="route('marcas.destroy', $marca)"
                                                 :mensagem="'Excluir a marca ' . $marca->nome . '?'" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3"><x-vazio icone="fa-tags">Nenhuma marca encontrada.</x-vazio></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $marcas->links() }}</div>

    {{-- Uma janela só, para criar e para editar. --}}
    <x-modal id="modal-marca" titulo="Nova marca" :acao="route('marcas.store')">
        <x-campo nome="nome" rotulo="Nome" maxlength="50" />
    </x-modal>
</x-layout>
