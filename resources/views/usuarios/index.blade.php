<x-layout titulo="Usuários">
    <x-slot:acoes>
        <a href="{{ route('usuarios.create') }}" class="btn btn-primary">
            <i class="fa-solid fa-user-plus me-1"></i> Novo usuário
        </a>
    </x-slot:acoes>

    <div class="d-flex justify-content-end mb-3">
        <x-busca :rota="route('usuarios.index')" placeholder="Nome ou e-mail">
            <select name="perfil" class="form-select w-auto" aria-label="Perfil">
                <option value="">Todos os perfis</option>
                @foreach ($perfis as $perfil)
                    <option value="{{ $perfil->codigo }}" @selected(request('perfil') === $perfil->codigo)>{{ $perfil->nome }}</option>
                @endforeach
            </select>
        </x-busca>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Perfis</th>
                        <th>Último acesso</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($usuarios as $usuario)
                        <tr>
                            <td>
                                <x-avatar :usuario="$usuario" class="me-2" />{{ $usuario->name }}
                                @unless ($usuario->ativo)
                                    <span class="badge text-bg-danger">inativo</span>
                                @endunless
                            </td>
                            <td>{{ $usuario->email }}</td>
                            <td>
                                @foreach ($usuario->perfis as $perfil)
                                    <span class="badge bg-body-secondary text-body border">{{ $perfil->nome }}</span>
                                @endforeach
                            </td>
                            <td>{{ $usuario->ultimo_acesso_em?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('usuarios.permissoes.edit', $usuario) }}" class="btn btn-sm btn-outline-secondary"
                                   title="Privilégios" aria-label="Privilégios">
                                    <i class="fa-solid fa-key"></i>
                                </a>
                                <a href="{{ route('usuarios.edit', $usuario) }}" class="btn btn-sm btn-outline-primary"
                                   title="Editar" aria-label="Editar">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                @unless ($usuario->is(auth()->user()))
                                    <x-botao-excluir :rota="route('usuarios.destroy', $usuario)"
                                                     :mensagem="'Excluir o usuário ' . $usuario->name . '?'" />
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-body-secondary">Nenhum usuário encontrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $usuarios->links() }}</div>
</x-layout>
