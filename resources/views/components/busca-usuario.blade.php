@props(['usuario' => null, 'nome' => 'user_id', 'rotulo' => 'Usuário'])

{{-- Mesma ideia da busca de clientes: o campo escondido guarda o id escolhido. --}}
<div class="mb-3" data-busca-usuario data-url="{{ route('usuarios.buscar') }}" data-vazio="Nenhum usuário disponível com esse nome ou e-mail.">
    <label for="{{ $nome }}-texto" class="form-label">{{ $rotulo }}</label>

    <input type="hidden" id="{{ $nome }}" name="{{ $nome }}" value="{{ $usuario?->id }}">

    <div class="position-relative">
        <input type="search" id="{{ $nome }}-texto" value="{{ $usuario?->name }}"
               @class(['form-control', 'is-invalid' => $errors->has($nome)])
               placeholder="Digite o nome ou o e-mail" autocomplete="off"
               role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="{{ $nome }}-lista">

        <ul id="{{ $nome }}-lista" class="list-group lista-sugestoes d-none" role="listbox"></ul>
    </div>

    <div class="form-text">Só aparecem usuários que ainda não são mecânicos.</div>

    @error($nome)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
