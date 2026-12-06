@use('App\Enums\SituacaoDoOrcamento')

<!DOCTYPE html>
<html lang="pt-BR">
<x-cabeca titulo="Orçamento" :privada="true" />
<body class="bg-body-tertiary">
    <main class="container py-4 py-md-5" style="max-width: 720px">
        <div class="d-flex align-items-center gap-3 mb-4">
            <span class="logo"><i class="fa-solid fa-screwdriver-wrench"></i></span>
            <div>
                <div class="fw-bold">{{ config('oficina.nome') }}</div>
                <small class="text-body-secondary">{{ config('oficina.telefone') }}</small>
            </div>
        </div>

        <x-alertas />

        <div class="card">
            <div class="card-body">
                <h1 class="h4">Orçamento da ordem {{ $ordem->id }}</h1>
                {{-- Só o primeiro nome: o link é a única credencial, mostramos o mínimo. --}}
                <p class="text-body-secondary mb-3">
                    Olá, {{ $ordem->cliente->user->primeiro_nome }}. Estes são os serviços e peças propostos para o seu carro.
                </p>

                <div class="d-flex align-items-center gap-2 mb-3">
                    <x-placa :placa="$ordem->veiculo->placa" />
                    <span>{{ $ordem->veiculo->descricao }}</span>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="text-end">Qtd.</th>
                                <th class="text-end">Preço</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($ordem->itens as $item)
                                <tr>
                                    <td>{{ $item->servico->nome }}</td>
                                    <td class="text-end">{{ $item->quantidade }}</td>
                                    <td class="text-end"><x-moeda :valor="$item->preco_unitario" /></td>
                                    <td class="text-end"><x-moeda :valor="$item->subtotal" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Total</th>
                                <th class="text-end fs-5"><x-moeda :valor="$ordem->total" /></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="card-footer p-3">
                @if ($situacao === SituacaoDoOrcamento::Aguardando)
                    <p class="small text-body-secondary">
                        Valor definido em {{ $orcamento->created_at->format('d/m/Y') }}. Vale até {{ $orcamento->expira_em->format('d/m/Y') }}.
                    </p>

                    <form method="POST" action="{{ $orcamento->linkDaResposta() }}" class="d-grid mb-3"
                          data-confirmar="Aprovar o orçamento de {{ number_format($ordem->total, 2, ',', '.') }} reais?">
                        @csrf
                        <input type="hidden" name="decisao" value="aprovado">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fa-solid fa-circle-check me-1"></i> Aprovar o orçamento
                        </button>
                    </form>

                    <details @if ($errors->has('motivo')) open @endif>
                        <summary class="text-body-secondary">Prefiro não aprovar</summary>
                        <form method="POST" action="{{ $orcamento->linkDaResposta() }}" class="mt-3">
                            @csrf
                            <input type="hidden" name="decisao" value="recusado">
                            <label for="motivo" class="form-label">Quer nos contar o motivo? (opcional)</label>
                            <textarea id="motivo" name="motivo" rows="2" maxlength="255"
                                      class="form-control mb-2 @error('motivo') is-invalid @enderror">{{ old('motivo') }}</textarea>
                            @error('motivo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <button type="submit" class="btn btn-outline-danger">
                                <i class="fa-solid fa-circle-xmark me-1"></i> Recusar o orçamento
                            </button>
                        </form>
                    </details>
                @elseif ($situacao === SituacaoDoOrcamento::Aprovado)
                    <div class="text-success fw-semibold">
                        <i class="fa-solid fa-circle-check me-1"></i>
                        Você aprovou este orçamento em {{ $orcamento->decidido_em->format('d/m/Y \à\s H:i') }}.
                    </div>
                @elseif ($situacao === SituacaoDoOrcamento::Recusado)
                    <div class="fw-semibold">
                        <i class="fa-solid fa-circle-xmark me-1 text-danger"></i>
                        Você recusou este orçamento em {{ $orcamento->decidido_em->format('d/m/Y \à\s H:i') }}.
                    </div>
                    @if ($orcamento->motivo)
                        <div class="small text-body-secondary texto-livre mt-1">{{ $orcamento->motivo }}</div>
                    @endif
                @else
                    <div class="fw-semibold">
                        <i class="fa-solid {{ $situacao->icone() }} me-1"></i> {{ $situacao->rotulo() }}
                    </div>
                    <p class="small text-body-secondary mb-0 mt-1">
                        Este orçamento não vale mais. Peça um novo pelo telefone {{ config('oficina.telefone') }}.
                    </p>
                @endif
            </div>
        </div>

        <p class="text-center small text-body-secondary mt-4 mb-0">
            Este link é só seu. Não o encaminhe.
        </p>
    </main>
</body>
</html>
