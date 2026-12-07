<x-layout titulo="Avaliações" subtitulo="O que os clientes disseram depois do serviço">
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="text-body-secondary small">Nota média</div>
                    @if ($total)
                        <div class="display-5 fw-bold">{{ number_format($media, 1, ',', '') }}</div>
                        <x-estrelas :nota="round($media)" />
                        <div class="text-body-secondary small mt-1">{{ $total }} {{ $total === 1 ? 'avaliação' : 'avaliações' }}</div>
                    @else
                        <div class="py-3 text-body-secondary">Ainda sem avaliações.</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-body-secondary small mb-2">Quantas de cada nota</div>
                    @foreach (range(5, 1) as $n)
                        @php($qtd = (int) ($distribuicao[$n] ?? 0))
                        <a href="{{ route('avaliacoes.index', ['nota' => $n]) }}" class="d-flex align-items-center gap-2 text-decoration-none text-body mb-1">
                            <span class="text-nowrap" style="width: 2.5rem">{{ $n }} <i class="fa-solid fa-star text-warning small" aria-hidden="true"></i></span>
                            <span class="progress flex-grow-1" role="progressbar" aria-label="Nota {{ $n }}" aria-valuenow="{{ $qtd }}" aria-valuemin="0" aria-valuemax="{{ $total }}">
                                <span class="progress-bar bg-warning" style="width: {{ $total ? round($qtd / $total * 100) : 0 }}%"></span>
                            </span>
                            <span class="text-body-secondary small text-end" style="width: 2rem">{{ $qtd }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-body-secondary small mb-2">Por responsável</div>
                    @forelse ($porMecanico as $linha)
                        <div class="d-flex justify-content-between gap-2 mb-1">
                            <span class="text-truncate">{{ $linha->nome }}</span>
                            {{-- Com poucas avaliações a média engana: mostramos quantas são e apagamos a nota. --}}
                            <span class="text-nowrap @if ($linha->total < 3) text-body-secondary @endif">
                                {{ number_format($linha->media, 1, ',', '') }}
                                <small class="text-body-secondary">({{ $linha->total }})</small>
                            </span>
                        </div>
                    @empty
                        <div class="text-body-secondary">Sem dados ainda.</div>
                    @endforelse
                    @if ($porMecanico->contains(fn ($l) => $l->total < 3))
                        <div class="form-text mt-2">Esmaecido: menos de 3 avaliações, ainda não é uma tendência.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('avaliacoes.index') }}" class="d-flex flex-wrap align-items-center gap-3 mb-3">
        <select name="nota" class="form-select w-auto" aria-label="Filtrar por nota">
            <option value="">Todas as notas</option>
            @foreach (range(5, 1) as $n)
                <option value="{{ $n }}" @selected((int) ($filtros['nota'] ?? 0) === $n)>{{ $n }} {{ $n === 1 ? 'estrela' : 'estrelas' }}</option>
            @endforeach
        </select>
        <div class="form-check">
            <input type="checkbox" class="form-check-input" id="comentario" name="comentario" value="1" @checked($filtros['comentario'] ?? false)>
            <label class="form-check-label" for="comentario">Só com comentário</label>
        </div>
        <button type="submit" class="btn btn-outline-primary">Filtrar</button>
        @if ($filtros)
            <a href="{{ route('avaliacoes.index') }}" class="btn btn-link">Limpar</a>
        @endif
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Nota</th>
                        <th>Cliente e carro</th>
                        <th>Responsável</th>
                        <th>Comentário</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($avaliacoes as $avaliacao)
                        @php($ordem = $avaliacao->ordemServico)
                        <tr>
                            <td class="text-nowrap">{{ $avaliacao->created_at->format('d/m/Y') }}</td>
                            <td class="text-nowrap">
                                <x-estrelas :nota="$avaliacao->nota" />
                                @if ($avaliacao->pedeRetorno())
                                    <span class="badge rounded-pill border bg-danger-subtle text-danger-emphasis border-danger-subtle ms-1">Pede retorno</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('ordens.show', $ordem) }}">OS {{ $ordem->id }}</a>
                                · {{ $ordem->cliente->user->name }}
                                <div class="small text-body-secondary">{{ $ordem->veiculo->descricao }}</div>
                            </td>
                            <td>{{ $ordem->mecanico->user->name }}</td>
                            <td class="texto-livre">{{ $avaliacao->comentario ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"><x-vazio icone="fa-star">Nenhuma avaliação encontrada.</x-vazio></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $avaliacoes->links() }}</div>
</x-layout>
