<x-layout titulo="Usuários">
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
                    </tr>
                </thead>
                <tbody>
                    @forelse ($usuarios as $usuario)
                        <tr>
                            <td>{{ $usuario->name }}</td>
                            <td>{{ $usuario->email }}</td>
                            <td>
                                @foreach ($usuario->perfis as $perfil)
                                    <span class="badge text-bg-secondary">{{ $perfil->nome }}</span>
                                @endforeach
                            </td>
                            <td>{{ $usuario->ultimo_acesso_em?->format('d/m/Y H:i') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-body-secondary">Nenhum usuário encontrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $usuarios->links() }}</div>
</x-layout>
