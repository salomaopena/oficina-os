<x-layout titulo="Mecânicos">
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('mecanicos.create') }}" class="btn btn-primary">
            <i class="fa-solid fa-plus me-1"></i> Novo mecânico
        </a>
        <a href="{{ route('especialidades.index') }}" class="btn btn-outline-primary">Especialidades</a>
        <a href="{{ route('habilidades.index') }}" class="btn btn-outline-primary">Habilidades</a>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Especialidade</th>
                        <th>Habilidades</th>
                        <th>Expediente</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mecanicos as $mecanico)
                        <tr>
                            <td>{{ $mecanico->user->name }}</td>
                            <td>{{ $mecanico->especialidade->nome }} ({{ $mecanico->nivel->rotulo() }})</td>
                            <td>
                                @foreach ($mecanico->habilidades as $habilidade)
                                    <span class="badge bg-body-secondary text-body border">{{ $habilidade->nome }}</span>
                                @endforeach
                            </td>
                            <td class="text-nowrap">
                                {{ $mecanico->hora_inicio ? substr($mecanico->hora_inicio, 0, 5) . ' às ' . substr($mecanico->hora_fim, 0, 5) : '—' }}
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('mecanicos.edit', $mecanico) }}" class="btn btn-sm btn-outline-primary"
                                   title="Editar" aria-label="Editar">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <x-botao-excluir :rota="route('mecanicos.destroy', $mecanico)"
                                                 :mensagem="'Excluir o mecânico ' . $mecanico->user->name . '?'" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-body-secondary">Nenhum mecânico cadastrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $mecanicos->links() }}</div>
</x-layout>
