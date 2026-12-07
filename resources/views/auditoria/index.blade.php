<x-layout titulo="Auditoria" subtitulo="Quem fez o quê, e quando. A trilha só cresce: ninguém a altera nem a apaga">
    <form method="GET" action="{{ route('auditoria.index') }}" class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <select name="entidade" class="form-select w-auto" aria-label="Tipo de registro">
            <option value="">Todos os registros</option>
            @foreach (\App\Models\Auditoria::ENTIDADES as $chave => $rotulo)
                <option value="{{ $chave }}" @selected(($filtros['entidade'] ?? null) === $chave)>{{ $rotulo }}</option>
            @endforeach
        </select>
        <select name="evento" class="form-select w-auto" aria-label="O que aconteceu">
            <option value="">Qualquer ação</option>
            @foreach (\App\Models\Auditoria::EVENTOS as $chave => $rotulo)
                <option value="{{ $chave }}" @selected(($filtros['evento'] ?? null) === $chave)>{{ $rotulo }}</option>
            @endforeach
        </select>
        <input type="number" name="registro" min="1" value="{{ $filtros['registro'] ?? '' }}" class="form-control w-auto" style="max-width: 8rem" placeholder="Nº do registro" aria-label="Número do registro">
        <button class="btn btn-outline-primary">Filtrar</button>
        @if ($filtros)
            <a href="{{ route('auditoria.index') }}" class="btn btn-link">Limpar</a>
        @endif
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr><th>Quando</th><th>Quem</th><th>Ação</th><th>Registro</th><th>O que mudou</th></tr>
                </thead>
                <tbody>
                    @forelse ($linhas as $linha)
                        <tr>
                            <td class="text-nowrap">{{ $linha->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                @if ($linha->usuario)
                                    {{ $linha->usuario->name }}
                                @else
                                    <span class="text-body-secondary">Sistema</span>
                                @endif
                            </td>
                            <td>
                                <span @class([
                                    'badge rounded-pill border',
                                    'bg-success-subtle text-success-emphasis border-success-subtle' => $linha->evento === 'criado',
                                    'bg-primary-subtle text-primary-emphasis border-primary-subtle' => in_array($linha->evento, ['alterado', 'restaurado', 'exportado']),
                                    'bg-danger-subtle text-danger-emphasis border-danger-subtle' => in_array($linha->evento, ['excluido', 'apagado', 'anonimizado']),
                                ])>{{ $linha->eventoRotulo() }}</span>
                            </td>
                            <td class="text-nowrap">
                                {{ $linha->entidadeRotulo() }}
                                <a href="{{ route('auditoria.index', ['entidade' => $linha->entidade, 'registro' => $linha->registro_id]) }}" class="text-body-secondary" title="Ver só a história deste registro">#{{ $linha->registro_id }}</a>
                            </td>
                            <td class="small">
                                @forelse ($linha->mudancas ?? [] as $campo => $par)
                                    <div>
                                        <strong>{{ $campo }}</strong>
                                        @if ($par === null)
                                            <span class="text-body-secondary">mudou (valor não registrado)</span>
                                        @else
                                            <span class="text-body-secondary">{{ $par[0] ?? 'vazio' }}</span>
                                            <i class="fa-solid fa-arrow-right-long text-body-secondary mx-1" aria-label="para"></i>{{ $par[1] ?? 'vazio' }}
                                        @endif
                                    </div>
                                @empty
                                    <span class="text-body-secondary">—</span>
                                @endforelse
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-body-secondary py-4">Nada registrado com este filtro.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $linhas->links() }}</div>
</x-layout>
