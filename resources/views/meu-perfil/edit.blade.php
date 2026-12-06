<x-layout titulo="Meu perfil">
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">Meus dados</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('perfil.update') }}" enctype="multipart/form-data" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="d-flex align-items-center gap-3 mb-3">
                            <x-avatar :usuario="$usuario" class="avatar-grande" />
                            <div>
                                <div>{{ $usuario->email }}</div>
                                <div class="small text-body-secondary">Para trocar o e-mail, fale com o administrador.</div>
                            </div>
                        </div>

                        <x-campo nome="name" rotulo="Nome" :valor="$usuario->name" />
                        <x-campo nome="telefone" rotulo="Telefone" :valor="$usuario->telefone" maxlength="20" />
                        <x-campo nome="endereco" rotulo="Endereço" :valor="$usuario->endereco" />
                        <x-campo nome="avatar" rotulo="Foto (até 1 MB)" tipo="file" accept="image/jpeg,image/png,image/webp" />

                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Salvar dados
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Segurança</div>
                <div class="card-body">
                    <p class="text-body-secondary">Ao trocar a senha, os outros aparelhos conectados saem do sistema.</p>
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-senha">
                        <i class="fa-solid fa-key me-1"></i> Alterar senha
                    </button>
                </div>
            </div>
        </div>
    </div>

    <x-modal id="modal-senha" titulo="Trocar a senha" :acao="route('perfil.senha')" metodo="PUT"
             botao="Alterar senha" icone="fa-key">
        <x-campo nome="senha_atual" rotulo="Senha atual" tipo="password" autocomplete="current-password" />
        <x-campo nome="password" rotulo="Nova senha" tipo="password" autocomplete="new-password" />
        <x-campo nome="password_confirmation" rotulo="Repita a nova senha" tipo="password" autocomplete="new-password" />
    </x-modal>
</x-layout>
