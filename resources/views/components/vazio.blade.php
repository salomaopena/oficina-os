@props(['icone' => 'fa-inbox'])

{{-- O que aparece quando uma lista não tem nada para mostrar. --}}
<div {{ $attributes->class('vazio') }}>
    <i class="fa-solid {{ $icone }}" aria-hidden="true"></i>
    <p class="mb-0">{{ $slot }}</p>
</div>
