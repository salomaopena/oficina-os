@php($avaliacao = $ordem->avaliacao)

<div class="card mb-3">
    <div class="card-header">Avaliação do cliente</div>
    <div class="card-body">
        @if ($avaliacao)
            <x-estrelas :nota="$avaliacao->nota" class="fs-5" />
            <span class="text-body-secondary small ms-1">em {{ $avaliacao->created_at->format('d/m/Y') }}</span>
            @if ($avaliacao->pedeRetorno())
                <span class="badge rounded-pill border bg-danger-subtle text-danger-emphasis border-danger-subtle ms-1">Pede retorno</span>
            @endif
            @if ($avaliacao->comentario)
                <p class="texto-livre mt-2 mb-0">{{ $avaliacao->comentario }}</p>
            @endif
        @else
            <p class="text-body-secondary mb-0">
                @if ($ordem->status === \App\Enums\StatusOs::Concluida)
                    O cliente ainda não avaliou. O link foi enviado junto com o aviso de conclusão.
                @else
                    O pedido de avaliação vai junto com o aviso de que o carro está pronto.
                @endif
            </p>
        @endif
    </div>
</div>
