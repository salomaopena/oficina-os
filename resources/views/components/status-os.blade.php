@props(['status'])

@php
    [$rotulo, $cor] = match ($status) {
        'pendente' => ['Pendente', 'text-bg-warning'],
        'em_andamento' => ['Em andamento', 'text-bg-primary'],
        'concluido' => ['Concluída', 'text-bg-success'],
        'cancelado' => ['Cancelada', 'text-bg-danger'],
        default => ['Desconhecido', 'text-bg-secondary'],
    };
@endphp

<span {{ $attributes->class(['badge', $cor]) }}>{{ $rotulo }}</span>
