@props(['status'])

<span {{ $attributes->class(['badge', $status->cor()]) }}>{{ $status->rotulo() }}</span>
