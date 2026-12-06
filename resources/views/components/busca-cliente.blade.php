@props(['cliente' => null, 'nome' => 'cliente_id', 'rotulo' => 'Cliente'])

{{-- A pessoa digita, o servidor responde, e o campo escondido guarda o id escolhido. --}}
<div class="mb-3" data-busca-cliente data-url="{{ route('clientes.buscar') }}">
    <label for="{{ $nome }}-texto" class="form-label">{{ $rotulo }}</label>

    <input type="hidden" id="{{ $nome }}" name="{{ $nome }}" value="{{ $cliente?->id }}" data-codigo="{{ $cliente?->getRouteKey() }}">

    <div class="position-relative">
        <input type="search" id="{{ $nome }}-texto" value="{{ $cliente?->user->name }}"
               @class(['form-control', 'is-invalid' => $errors->has($nome)])
               placeholder="Digite o nome, o documento ou o e-mail" autocomplete="off"
               role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="{{ $nome }}-lista">

        <ul id="{{ $nome }}-lista" class="list-group lista-sugestoes d-none" role="listbox"></ul>
    </div>

    @error($nome)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
