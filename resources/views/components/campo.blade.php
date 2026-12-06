@props(['nome', 'rotulo', 'tipo' => 'text', 'valor' => null])

<div class="mb-3">
    <label for="{{ $nome }}" class="form-label">{{ $rotulo }}</label>

    <input type="{{ $tipo }}" id="{{ $nome }}" name="{{ $nome }}"
           @unless (in_array($tipo, ['password', 'file'])) value="{{ old($nome, $valor) }}" @endunless
           {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($nome)]) }}>

    @error($nome)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
