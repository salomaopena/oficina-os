@props(['titulo', 'valor', 'icone', 'cor' => 'primary', 'href' => null])

<div class="card border-0 shadow-sm h-100 position-relative">
    <div class="card-body d-flex align-items-center gap-3">
        <span class="fs-3 text-{{ $cor }}">
            <i class="fa-solid {{ $icone }} fa-fw"></i>
        </span>
        <div>
            <div class="text-body-secondary">{{ $titulo }}</div>
            <div class="fs-4 fw-bold">{{ $valor }}</div>
            @if ($href)
                {{-- stretched-link: o cartão inteiro vira clicável --}}
                <a href="{{ $href }}" class="stretched-link small">Ver</a>
            @endif
        </div>
    </div>
</div>
