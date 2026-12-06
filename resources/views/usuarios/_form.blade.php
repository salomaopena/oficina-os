@csrf

<div class="row">
    <div class="col-md-6">
        <x-campo nome="name" rotulo="Nome" :valor="$usuario->name" />
    </div>
    <div class="col-md-6">
        <x-campo nome="email" rotulo="E-mail" tipo="email" :valor="$usuario->email" autocomplete="off" />
    </div>
    <div class="col-md-4">
        <x-campo nome="telefone" rotulo="Telefone" :valor="$usuario->telefone" maxlength="20" />
    </div>
    <div class="col-md-8">
        <x-campo nome="endereco" rotulo="Endereço" :valor="$usuario->endereco" />
    </div>
    <div class="col-md-6">
        <x-campo nome="password" :rotulo="$usuario->exists ? 'Nova senha (em branco mantém a atual)' : 'Senha'"
                 tipo="password" autocomplete="new-password" />
    </div>
    <div class="col-md-6">
        <x-campo nome="password_confirmation" rotulo="Repita a senha" tipo="password" autocomplete="new-password" />
    </div>
</div>

@php
    $marcados = old('_token') ? old('perfis', []) : $perfisDoUsuario;
@endphp

<fieldset class="mb-3">
    <legend class="fs-6">Perfis</legend>
    @foreach ($perfis as $perfil)
        <div class="form-check form-check-inline">
            <input class="form-check-input @error('perfis') is-invalid @enderror" type="checkbox" name="perfis[]"
                   value="{{ $perfil->id }}" id="perfil-{{ $perfil->id }}" @checked(in_array($perfil->id, $marcados))>
            <label class="form-check-label" for="perfil-{{ $perfil->id }}">{{ $perfil->nome }}</label>
        </div>
    @endforeach
    @error('perfis')
        <div class="text-danger small">{{ $message }}</div>
    @enderror
</fieldset>

<div class="form-check mb-3">
    <input class="form-check-input @error('ativo') is-invalid @enderror" type="checkbox" id="ativo" name="ativo" value="1"
           @checked(old('_token') ? old('ativo') : $usuario->ativo)>
    <label class="form-check-label" for="ativo">Conta ativa (pode entrar no sistema)</label>
    @error('ativo')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<button type="submit" class="btn btn-primary">
    <i class="fa-solid fa-floppy-disk me-1"></i> Salvar
</button>
<a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
