@use('App\Enums\ItemLixeira')

<x-layout titulo="Lixeira">
    <ul class="nav nav-tabs mb-3">
        @foreach (ItemLixeira::cases() as $opcao)
            <li class="nav-item">
                <a href="{{ route('lixeira.index', $opcao) }}" @class(['nav-link', 'active' => $opcao === $tipo])>
                    {{ $opcao->rotulo() }}
                </a>
            </li>
        @endforeach
    </ul>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Excluído em</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($itens as $item)
                        <tr>
                            <td>{{ $tipo->nomeDe($item) }}</td>
                            <td>{{ $item->deleted_at->format('d/m/Y H:i') }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('lixeira.restaurar', [$tipo, $item->getRouteKey()]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-success">
                                        <i class="fa-solid fa-rotate-left me-1"></i> Restaurar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3"><x-vazio icone="fa-trash-can">Nada na lixeira.</x-vazio></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $itens->links() }}</div>
</x-layout>
