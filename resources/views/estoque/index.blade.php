<x-layout titulo="Estoque" subtitulo="Peças, entradas de compra e contagem física">
    <div class="d-flex justify-content-end mb-3">
        <x-busca :rota="route('estoque.index')" placeholder="Nome da peça" />
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Peça</th>
                        <th class="text-end">Em estoque</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pecas as $peca)
                        <tr>
                            <td>
                                {{ $peca->nome }}
                                @if (! $peca->ativo)
                                    <span class="badge text-bg-secondary ms-1">inativa</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <span @class(['fw-semibold', 'text-danger' => $peca->estoque === 0])>{{ $peca->estoque }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-success"
                                        data-bs-toggle="modal" data-bs-target="#modal-entrada"
                                        data-acao="{{ route('estoque.entrada', $peca) }}"
                                        data-titulo="Entrada: {{ $peca->nome }}"
                                        data-valores="{{ json_encode(['quantidade' => '', 'observacao' => '']) }}">
                                    <i class="fa-solid fa-arrow-down me-1"></i> Entrada
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-warning"
                                        data-bs-toggle="modal" data-bs-target="#modal-ajuste"
                                        data-acao="{{ route('estoque.ajuste', $peca) }}"
                                        data-titulo="Contagem: {{ $peca->nome }}"
                                        data-valores="{{ json_encode(['contado' => $peca->estoque, 'motivo' => '']) }}">
                                    <i class="fa-solid fa-clipboard-check me-1"></i> Contagem
                                </button>
                                <a href="{{ route('estoque.show', $peca) }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="fa-solid fa-clock-rotate-left me-1"></i> Histórico
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><x-vazio icone="fa-boxes-stacked">Nenhuma peça encontrada.</x-vazio></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $pecas->links() }}</div>

    <x-modal id="modal-entrada" titulo="Entrada" :acao="route('estoque.index')" botao="Registrar entrada"
             icone="fa-arrow-down" cor="success">
        <x-campo nome="quantidade" rotulo="Quantidade que chegou" tipo="number" min="1" />
        <x-campo nome="observacao" rotulo="Observação (nota fiscal, fornecedor…)" maxlength="255" />
    </x-modal>

    <x-modal id="modal-ajuste" titulo="Contagem" :acao="route('estoque.index')" botao="Ajustar"
             icone="fa-clipboard-check" cor="warning">
        <p class="small text-body-secondary">Conte a prateleira e digite quanto <strong>tem</strong>. O sistema lança a diferença.</p>
        <x-campo nome="contado" rotulo="Quantidade contada" tipo="number" min="0" />
        <x-campo nome="motivo" rotulo="Motivo (perda, quebra, erro de lançamento…)" maxlength="255" />
    </x-modal>
</x-layout>
