@php
    $vigente = $ordem->orcamentoVigente();
    $situacao = $vigente?->situacao();
@endphp

<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center gap-2">
        <span>
            Orçamento
            @if ($situacao)
                <span class="badge text-bg-{{ $situacao->cor() }} ms-1">
                    <i class="fa-solid {{ $situacao->icone() }} me-1"></i>{{ $situacao->rotulo() }}
                </span>
            @endif
        </span>
        @can('enviarOrcamento', $ordem)
            <form method="POST" action="{{ route('ordens.orcamentos.store', $ordem) }}" class="d-inline"
                  data-confirmar="Enviar o orçamento de {{ number_format($ordem->total, 2, ',', '.') }} reais para o e-mail do cliente?">
                @csrf
                <button type="submit" class="btn btn-sm btn-primary" @disabled($ordem->itens->isEmpty())>
                    <i class="fa-solid fa-paper-plane me-1"></i> {{ $vigente ? 'Enviar de novo' : 'Enviar ao cliente' }}
                </button>
            </form>
        @endcan
    </div>

    <div class="card-body">
        @if (! $vigente)
            <p class="text-body-secondary mb-0">
                Ainda não enviado. O cliente recebe um link, vê os itens e aprova sem precisar de senha.
            </p>
        @else
            <div class="small text-body-secondary">
                Enviado em {{ $vigente->created_at->format('d/m/Y H:i') }}
                @can('verBastidores', $ordem) por {{ $vigente->enviadoPor->name }} @endcan
                · <x-moeda :valor="$vigente->total" /> · vale até {{ $vigente->expira_em->format('d/m/Y') }}
            </div>

            @if ($vigente->decidido_em)
                <div class="mt-2">
                    Respondido em {{ $vigente->decidido_em->format('d/m/Y H:i') }}
                    @can('verBastidores', $ordem)
                        <span class="text-body-secondary">(IP {{ $vigente->decidido_ip }})</span>
                    @endcan
                    @if ($vigente->motivo)
                        <div class="texto-livre text-body-secondary">{{ $vigente->motivo }}</div>
                    @endif
                </div>
            @endif

            @if ($situacao === App\Enums\SituacaoDoOrcamento::Desatualizado)
                <div class="alert alert-warning mt-3 mb-0 py-2 small">
                    Os itens mudaram depois do envio. O que o cliente viu não é mais o que está na ordem:
                    envie um orçamento novo.
                </div>
            @endif

            {{-- O link, para colar no WhatsApp. Só quem envia vê. --}}
            @can('enviarOrcamento', $ordem)
                @if ($situacao === App\Enums\SituacaoDoOrcamento::Aguardando)
                    <label for="link-orcamento" class="form-label small mt-3 mb-1">Link do cliente</label>
                    <div class="input-group input-group-sm">
                        <input type="text" id="link-orcamento" class="form-control" readonly value="{{ $vigente->link() }}">
                        <button type="button" class="btn btn-outline-secondary" data-copiar="#link-orcamento">
                            <i class="fa-solid fa-copy me-1"></i> Copiar
                        </button>
                    </div>
                @endif
            @endcan
        @endif
    </div>
</div>
