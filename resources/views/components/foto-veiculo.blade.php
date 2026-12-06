@props(['veiculo'])

@if ($veiculo->foto)
    <img src="{{ asset('storage/' . $veiculo->foto) }}" alt="Foto do veículo {{ $veiculo->placa }}"
         {{ $attributes->class('rounded object-fit-cover') }}>
@else
    <span {{ $attributes->class('rounded bg-body-secondary text-body-secondary d-inline-flex align-items-center justify-content-center') }}>
        <i class="fa-solid fa-car" aria-hidden="true"></i>
    </span>
@endif
