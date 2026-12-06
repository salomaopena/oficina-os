@props(['situacao'])

{{-- Mesmo padrão da etiqueta de status: fundo suave, texto forte. --}}
<span {{ $attributes->class([
    'badge rounded-pill border',
    "bg-{$situacao->cor()}-subtle",
    "text-{$situacao->cor()}-emphasis",
    "border-{$situacao->cor()}-subtle",
]) }}>{{ $situacao->rotulo() }}</span>
