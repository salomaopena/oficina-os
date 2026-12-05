<x-layout titulo="Usuários">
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
                    @foreach ($usuarios as $usuario)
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
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layout>
