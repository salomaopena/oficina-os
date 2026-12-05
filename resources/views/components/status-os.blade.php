@props(['status'])

@php
    $rotulo = match ($status) {
        'pendente' => 'Pendente',
        'em_andamento' => 'Em andamento',
        'concluido' => 'Concluída',
        'cancelado' => 'Cancelada',
        default => 'Desconhecido',
    };
@endphp

<strong {{ $attributes }}>{{ $rotulo }}</strong>
