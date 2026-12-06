@props(['rota', 'placeholder' => 'Buscar'])

{{-- GET: a busca fica no endereço, dá para salvar e compartilhar. Por isso não tem @csrf. --}}
<form method="GET" action="{{ $rota }}" class="d-flex flex-wrap gap-2" role="search">
    {{ $slot }}

    <input type="search" name="busca" value="{{ request('busca') }}" placeholder="{{ $placeholder }}"
           aria-label="{{ $placeholder }}" class="form-control w-auto">

    <button type="submit" class="btn btn-outline-primary">
        <i class="fa-solid fa-magnifying-glass me-1"></i> Buscar
    </button>

    @if (request()->query())
        <a href="{{ $rota }}" class="btn btn-link">Limpar</a>
    @endif
</form>
