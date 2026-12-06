@props(['nome', 'rotulo', 'opcoes', 'valor' => null, 'vazio' => 'Selecione…'])

<div class="mb-3">
    <label for="{{ $nome }}" class="form-label">{{ $rotulo }}</label>

    <select id="{{ $nome }}" name="{{ $nome }}"
            {{ $attributes->class(['form-select', 'is-invalid' => $errors->has($nome)]) }}>
        <option value="">{{ $vazio }}</option>
        @foreach ($opcoes as $id => $texto)
            <option value="{{ $id }}" @selected((string) old($nome, $valor) === (string) $id)>{{ $texto }}</option>
        @endforeach
    </select>

    @error($nome)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
