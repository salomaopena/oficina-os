@use('App\Enums\Nivel')

@csrf

<div class="row">
    <div class="col-md-6">
        <x-selecao nome="especialidade_id" rotulo="Especialidade" :opcoes="$especialidades" :valor="$mecanico->especialidade_id" />
    </div>
    <div class="col-md-6">
        <x-selecao nome="nivel" rotulo="Nível" :opcoes="Nivel::opcoes()" :valor="$mecanico->nivel?->value" />
    </div>
    <div class="col-md-6">
        <x-campo nome="hora_inicio" rotulo="Início do expediente" tipo="time"
                 :valor="$mecanico->hora_inicio ? substr($mecanico->hora_inicio, 0, 5) : null" />
    </div>
    <div class="col-md-6">
        <x-campo nome="hora_fim" rotulo="Fim do expediente" tipo="time"
                 :valor="$mecanico->hora_fim ? substr($mecanico->hora_fim, 0, 5) : null" />
    </div>
</div>

@php
    // Depois de um erro vale o que foi enviado; antes disso, o que está no banco.
    $marcadas = old('_token') ? old('habilidades', []) : $mecanico->habilidades->pluck('id')->all();
@endphp

<fieldset class="mb-3">
    <legend class="fs-6">Habilidades</legend>
    <div class="row">
        @foreach ($habilidades as $habilidade)
            <div class="col-md-4">
                <div class="form-check">
                    {{-- Os colchetes em habilidades[] fazem o PHP receber um array. --}}
                    <input class="form-check-input" type="checkbox" name="habilidades[]" value="{{ $habilidade->id }}"
                           id="habilidade-{{ $habilidade->id }}" @checked(in_array($habilidade->id, $marcadas))>
                    <label class="form-check-label" for="habilidade-{{ $habilidade->id }}">{{ $habilidade->nome }}</label>
                </div>
            </div>
        @endforeach
    </div>
</fieldset>

<button type="submit" class="btn btn-primary">
    <i class="fa-solid fa-floppy-disk me-1"></i> Salvar
</button>
<a href="{{ route('mecanicos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
