<x-layout :titulo="$peca->nome" :subtitulo="'Histórico de estoque · hoje: ' . $peca->estoque">
    <x-slot:acoes>
        <a href="{{ route('estoque.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Voltar ao estoque
        </a>
    </x-slot:acoes>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Quando</th>
                        <th>O quê</th>
                        <th class="text-end">Quantidade</th>
                        <th class="text-end">Ficou</th>
                        <th>Quem</th>
                        <th>Detalhe</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movimentacoes as $linha)
                        <tr>
                            <td class="text-nowrap">{{ $linha->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                <span class="badge rounded-pill border bg-{{ $linha->tipo->cor() }}-subtle text-{{ $linha->tipo->cor() }}-emphasis border-{{ $linha->tipo->cor() }}-subtle">
                                    {{ $linha->tipo->rotulo() }}
                                </span>
                            </td>
                            <td class="text-end fw-medium">{{ $linha->quantidade > 0 ? '+' : '' }}{{ $linha->quantidade }}</td>
                            <td class="text-end">{{ $linha->saldo_apos }}</td>
                            <td>{{ $linha->user?->name ?? 'Sistema' }}</td>
                            <td>
                                @if ($linha->ordemServico)
                                    <a href="{{ route('ordens.show', $linha->ordemServico) }}">OS {{ $linha->ordem_servico_id }}</a>
                                @endif
                                {{ $linha->observacao }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-vazio icone="fa-clock-rotate-left">Nenhuma movimentação ainda.</x-vazio></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $movimentacoes->links() }}</div>
</x-layout>
