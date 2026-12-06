@props(['nome', 'rotulo', 'valor' => null])

<div class="mb-3">
    <label for="{{ $nome }}" class="form-label">{{ $rotulo }}</label>

    <textarea id="{{ $nome }}" name="{{ $nome }}"
              {{ $attributes->merge(['rows' => 3])->class(['form-control', 'is-invalid' => $errors->has($nome)]) }}>{{ old($nome, $valor) }}</textarea>

    @error($nome)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
