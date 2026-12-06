<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center gap-2">
        Serviços e peças
        @can('gerenciarItens', $ordem)
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modal-item">
                <i class="fa-solid fa-plus me-1"></i> Adicionar
            </button>
        @endcan
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Item</th>
                    @can('verBastidores', $ordem)
                        <th>Executado por</th>
                    @endcan
                    <th class="text-end">Qtd.</th>
                    <th class="text-end">Preço</th>
                    <th class="text-end">Subtotal</th>
                    @can('gerenciarItens', $ordem)
                        <th class="text-end">Ações</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($ordem->itens as $item)
                    <tr>
                        <td>{{ $item->servico->nome }}</td>
                        @can('verBastidores', $ordem)
                            <td>{{ $item->mecanico?->user->name ?? '—' }}</td>
                        @endcan
                        <td class="text-end">{{ $item->quantidade }}</td>
                        <td class="text-end">
                            <x-moeda :valor="$item->preco_unitario" />
                            @if (auth()->user()->ehDaEquipe() && $item->precoMudou())
                                <div class="small text-body-secondary">hoje: <x-moeda :valor="$item->servico->preco" /></div>
                            @endif
                        </td>
                        <td class="text-end"><x-moeda :valor="$item->subtotal" /></td>
                        @can('gerenciarItens', $ordem)
                            <td class="text-end">
                                <x-botao-excluir :rota="route('ordens.itens.destroy', [$ordem, $item])"
                                                 :mensagem="'Remover ' . $item->servico->nome . '?'" />
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr>
                        <td colspan="6"><x-vazio icone="fa-screwdriver-wrench">Nenhum item lançado.</x-vazio></td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="{{ auth()->user()->can('verBastidores', $ordem) ? 4 : 3 }}" class="text-end">Total</th>
                    <th class="text-end"><x-moeda :valor="$ordem->total" /></th>
                    @can('gerenciarItens', $ordem)
                        <th></th>
                    @endcan
                </tr>
            </tfoot>
        </table>
    </div>
</div>

@can('gerenciarItens', $ordem)
    <x-modal id="modal-item" titulo="Adicionar serviço ou peça" :acao="route('ordens.itens.store', $ordem)"
             botao="Adicionar" icone="fa-plus">
        <x-selecao nome="servico_id" rotulo="Serviço ou peça" :opcoes="$catalogo" />
        <x-selecao nome="mecanico_id" rotulo="Quem executa (só serviços)" :opcoes="$equipe" vazio="O mecânico responsável" />
        <x-campo nome="quantidade" rotulo="Quantidade" tipo="number" valor="1" min="1" />
    </x-modal>
@endcan
