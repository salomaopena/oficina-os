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

                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="aviso_whatsapp" name="aviso_whatsapp" value="1"
                                   @checked(old('aviso_whatsapp', $usuario->aviso_whatsapp_em !== null))>
                            <label class="form-check-label" for="aviso_whatsapp">
                                Quero receber avisos no WhatsApp
                            </label>
                            <div class="form-text">
                                Usamos o celular acima só para avisar que o carro está pronto e enviar orçamentos. Pode desligar quando quiser.
                                @if ($usuario->aviso_whatsapp_em)
                                    Aceito em {{ $usuario->aviso_whatsapp_em->format('d/m/Y') }}.
                                @endif
                            </div>
                        </div>
                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="lembretes_revisao" name="lembretes_revisao" value="1"
                                   @checked(old('lembretes_revisao', $usuario->lembretes_revisao_em !== null))>
                            <label class="form-check-label" for="lembretes_revisao">
                                Quero receber lembretes de revisão do meu veículo
                            </label>
                            <div class="form-text">
                                Avisamos por e-mail (e pelo WhatsApp, se você o aceitou acima) quando o carro passar muito tempo sem visita. Pode desligar quando quiser.
                                @if ($usuario->lembretes_revisao_em)
                                    Aceito em {{ $usuario->lembretes_revisao_em->format('d/m/Y') }}.
                                @endif
                            </div>
                        </div>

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

            <div class="card mt-3">
                <div class="card-header">Seus dados</div>
                <div class="card-body">
                    <p class="text-body-secondary">
                        Você pode baixar uma cópia de tudo o que a oficina guarda sobre você: cadastro, veículos, ordens de serviço, pagamentos e horários.
                    </p>
                    <a href="{{ route('perfil.dados') }}" class="btn btn-outline-primary">
                        <i class="fa-solid fa-download me-1"></i> Baixar meus dados
                    </a>
                    <p class="form-text mt-3 mb-0">
                        Para pedir que seus dados sejam apagados, fale com a oficina: {{ config('oficina.telefone') }}.
                    </p>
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
