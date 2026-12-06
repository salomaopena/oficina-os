<x-layout :titulo="'Privilégios: ' . $usuario->name">
    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <div>
                <x-avatar :usuario="$usuario" class="me-2" /><strong>{{ $usuario->name }}</strong>
                <span class="text-body-secondary">{{ $usuario->email }}</span>
                <div class="mt-1">
                    @foreach ($usuario->perfis as $perfil)
                        <span class="badge bg-body-secondary text-body border">{{ $perfil->nome }}</span>
                    @endforeach
                </div>
            </div>
            <a href="{{ route('usuarios.edit', $usuario) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Voltar ao usuário
            </a>
        </div>
    </div>

    @if ($ehAdmin)
        <div class="alert alert-info">
            <i class="fa-solid fa-shield-halved me-1"></i>
            O administrador tem <strong>todos</strong> os privilégios e ninguém os retira: assim ninguém se tranca do lado de fora.
        </div>
    @else
        <p class="text-body-secondary">
            O <strong>perfil</strong> dá o ponto de partida e decide <em>quais dados</em> a pessoa enxerga.
            Aqui você decide, privilégio a privilégio, o que ela <em>pode fazer</em>.
            Gerir usuários e privilégios continua só com o administrador.
        </p>
    @endif

    <form method="POST" action="{{ route('usuarios.permissoes.update', $usuario) }}">
        @csrf
        @method('PUT')

        <div class="row g-3">
            @foreach ($grupos as $grupo => $permissoes)
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header fw-semibold">{{ $grupo }}</div>
                        <ul class="list-group list-group-flush">
                            @foreach ($permissoes as $permissao)
                                @php
                                    $doPerfil = $padrao->contains($permissao->value);
                                    $ajuste = $ajustes->get($permissao->value); // true, false ou null
                                    $marcada = $ehAdmin || ($ajuste ?? $doPerfil);
                                @endphp
                                <li class="list-group-item d-flex align-items-center gap-2">
                                    <div class="form-check mb-0 flex-grow-1">
                                        <input class="form-check-input" type="checkbox" name="permissoes[]"
                                               value="{{ $permissao->value }}" id="p-{{ $permissao->value }}"
                                               @checked($marcada) @disabled($ehAdmin)>
                                        <label class="form-check-label" for="p-{{ $permissao->value }}">
                                            {{ $permissao->nome() }}
                                        </label>
                                    </div>
                                    @unless ($ehAdmin)
                                        @if ($ajuste === true)
                                            <span class="badge text-bg-success">concedido</span>
                                        @elseif ($ajuste === false)
                                            <span class="badge text-bg-danger">retirado</span>
                                        @elseif ($doPerfil)
                                            <span class="badge bg-body-secondary text-body border">do perfil</span>
                                        @endif
                                    @endunless
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endforeach
        </div>

        @unless ($ehAdmin)
            <div class="mt-3 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Salvar privilégios
                </button>
                @if ($ajustes->isNotEmpty())
                    <button type="submit" form="voltar-ao-padrao" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-rotate-left me-1"></i> Voltar ao padrão do perfil
                    </button>
                @endif
            </div>
        @endunless
    </form>

    @if ($ajustes->isNotEmpty() && ! $ehAdmin)
        <form id="voltar-ao-padrao" method="POST" action="{{ route('usuarios.permissoes.destroy', $usuario) }}">
            @csrf
            @method('DELETE')
        </form>
    @endif
</x-layout>
