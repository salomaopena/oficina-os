@props(['titulo', 'valor', 'icone', 'cor' => 'primary', 'href' => null])

<div @class(['card h-100 position-relative indicador', 'indicador-clicavel' => $href])>
    <div class="card-body d-flex justify-content-between align-items-start gap-3">
        <div>
            <div class="text-body-secondary small fw-medium">{{ $titulo }}</div>
            <div class="indicador-valor">{{ $valor }}</div>
        </div>

        <span class="indicador-icone bg-{{ $cor }}-subtle text-{{ $cor }}-emphasis">
            <i class="fa-solid {{ $icone }}" aria-hidden="true"></i>
        </span>
    </div>

    @if ($href)
        {{-- stretched-link: o cartão inteiro vira clicável --}}
        <a href="{{ $href }}" class="stretched-link"><span class="visually-hidden">Ver {{ $titulo }}</span></a>
    @endif
</div>
