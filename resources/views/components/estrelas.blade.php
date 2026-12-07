@props(['nota'])

{{-- Cinco estrelas, as da nota cheias. Para quem não vê a cor, o texto fica escondido, mas lido. --}}
<span {{ $attributes->class('text-warning text-nowrap') }}>
    @foreach (range(1, 5) as $n)
        <i class="fa-{{ $n <= $nota ? 'solid' : 'regular' }} fa-star" aria-hidden="true"></i>
    @endforeach
    <span class="visually-hidden">{{ $nota }} de 5</span>
</span>
