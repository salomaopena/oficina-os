@props(['usuario'])

@if ($usuario->avatar)
    <img src="{{ asset('storage/' . $usuario->avatar) }}" alt=""
         {{ $attributes->class('avatar rounded-circle object-fit-cover') }}>
@else
    <i {{ $attributes->class('fa-solid fa-circle-user') }} aria-hidden="true"></i>
@endif
