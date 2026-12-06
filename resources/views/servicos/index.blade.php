@use('App\Enums\TipoServico')

<x-layout titulo="Serviços e peças">
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <a href="{{ route('servicos.create') }}" class="btn btn-primary">
            <i class="fa-solid fa-plus me-1"></i> Novo item
        </a>

        <x-busca :rota="route('servicos.index')" placeholder="Nome">
            <select name="tipo" class="form-select w-auto" aria-label="Tipo">
                <option value="">Todos os tipos</option>
                @foreach (TipoServico::opcoes() as $valor => $rotulo)
                    <option value="{{ $valor }}" @selected(request('tipo') === $valor)>{{ $rotulo }}</option>
                @endforeach
            </select>
        </x-busca>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Tipo</th>
                        <th class="text-end">Preço</th>
                        <th class="text-end">Estoque</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($servicos as $servico)
                        <tr>
                            <td>
                                {{ $servico->nome }}
                                @unless ($servico->ativo)
                                    <span class="badge text-bg-secondary">inativo</span>
                                @endunless
                            </td>
                            <td>{{ $servico->tipo->rotulo() }}</td>
                            <td class="text-end"><x-moeda :valor="$servico->preco" /></td>
                            <td class="text-end">{{ $servico->estoque ?? '—' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('servicos.edit', $servico) }}" class="btn btn-sm btn-outline-primary"
                                   title="Editar" aria-label="Editar">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <x-botao-excluir :rota="route('servicos.destroy', $servico)"
                                                 :mensagem="'Excluir ' . $servico->nome . '?'" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-body-secondary">Nenhum item encontrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $servicos->links() }}</div>
</x-layout>
