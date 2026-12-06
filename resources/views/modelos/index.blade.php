<x-layout titulo="Modelos">
    <x-slot:acoes>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-modelo"
                data-acao="{{ route('modelos.store') }}" data-titulo="Novo modelo"
                data-valores="{{ json_encode(['marca_id' => '', 'nome' => '']) }}">
            <i class="fa-solid fa-plus me-1"></i> Novo modelo
        </button>
    </x-slot:acoes>

    <div class="d-flex justify-content-end mb-3">
        <x-busca :rota="route('modelos.index')" placeholder="Nome do modelo">
            <select id="filtro_marca_id" name="marca_id" class="form-select w-auto" aria-label="Marca">
                <option value="">Todas as marcas</option>
                @foreach ($marcas as $marca)
                    <option value="{{ $marca->getRouteKey() }}" @selected(request('marca_id') === $marca->getRouteKey())>{{ $marca->nome }}</option>
                @endforeach
            </select>

            <select name="modelo_id" class="form-select w-auto" aria-label="Modelo"
                    data-depende-de="filtro_marca_id" data-valor="codigo" data-url="{{ route('marcas.modelos', '__ID__') }}">
                <option value="">Todos os modelos</option>
                @foreach ($modelosDaMarca as $opcao)
                    <option value="{{ $opcao->getRouteKey() }}" @selected(request('modelo_id') === $opcao->getRouteKey())>{{ $opcao->nome }}</option>
                @endforeach
            </select>
        </x-busca>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Marca</th>
                        <th>Modelo</th>
                        <th>Veículos</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($modelos as $modelo)
                        <tr>
                            <td>{{ $modelo->marca->nome }}</td>
                            <td>{{ $modelo->nome }}</td>
                            <td>{{ $modelo->veiculos_count }}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary" title="Editar" aria-label="Editar"
                                        data-bs-toggle="modal" data-bs-target="#modal-modelo"
                                        data-acao="{{ route('modelos.update', $modelo) }}" data-metodo="PUT"
                                        data-titulo="Editar modelo" data-valores="{{ json_encode($modelo->only('marca_id', 'nome')) }}">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <x-botao-excluir :rota="route('modelos.destroy', $modelo)"
                                                 :mensagem="'Excluir o modelo ' . $modelo->nome . '?'" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4"><x-vazio icone="fa-car-side">Nenhum modelo encontrado.</x-vazio></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $modelos->links() }}</div>

    <x-modal id="modal-modelo" titulo="Novo modelo" :acao="route('modelos.store')">
        <x-selecao nome="marca_id" rotulo="Marca" :opcoes="$marcas->pluck('nome', 'id')" />
        <x-campo nome="nome" rotulo="Nome do modelo" maxlength="50" />
    </x-modal>
</x-layout>
