@props(['usuario'])

@if ($usuario->avatar)
    <img src="{{ asset('storage/' . $usuario->avatar) }}" alt=""
         {{ $attributes->class('avatar rounded-circle object-fit-cover') }}>
@else
    {{-- Sem foto: as iniciais, sempre com a mesma cor para a mesma pessoa. --}}
    <span {{ $attributes->class('avatar avatar-iniciais') }}
          style="--matiz: {{ ($usuario->id * 47) % 360 }}" aria-hidden="true">{{ $usuario->iniciais }}</span>
@endif
