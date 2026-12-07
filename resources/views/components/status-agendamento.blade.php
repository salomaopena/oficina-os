@props(['status'])

<span {{ $attributes->class([
    'badge rounded-pill border',
    "bg-{$status->cor()}-subtle",
    "text-{$status->cor()}-emphasis",
    "border-{$status->cor()}-subtle",
]) }}>
    <i class="fa-solid {{ $status->icone() }} me-1" aria-hidden="true"></i>{{ $status->rotulo() }}
</span>
