@props(['opcoes', 'valor' => []])

@php
    // Depois de um erro, vale o que a pessoa marcou (mesmo que seja nada); senão, o que já estava salvo.
    $marcados = collect(session()->hasOldInput() ? old('apoio', []) : $valor)->map(fn ($id) => (string) $id)->all();
    $erro = $errors->first('apoio') ?: $errors->first('apoio.*');
@endphp

<fieldset class="mb-3">
    <legend class="form-label fs-6">Mecânicos de apoio (opcional)</legend>
    <div class="form-text mt-0 mb-2">Outros especialistas chamados para o mesmo carro.</div>

    <div @class(['border rounded p-2 overflow-auto', 'border-danger' => $erro]) style="max-height: 11rem">
        @forelse ($opcoes as $id => $texto)
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="apoio[]" value="{{ $id }}"
                       id="apoio-{{ $id }}" @checked(in_array((string) $id, $marcados, true))>
                <label class="form-check-label" for="apoio-{{ $id }}">{{ $texto }}</label>
            </div>
        @empty
            <span class="text-body-secondary small">Nenhum mecânico cadastrado.</span>
        @endforelse
    </div>

    @if ($erro)
        <div class="text-danger small mt-1">{{ $erro }}</div>
    @endif
</fieldset>
