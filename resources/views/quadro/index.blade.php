@use('App\Models\Mecanico')

@php
    $podeMover = $colunas->flatMap->ordens->contains(fn ($ordem) => auth()->user()->can('mudarStatus', $ordem));
@endphp

<x-layout titulo="Quadro"
          :subtitulo="$podeMover ? 'Arraste um cartão para mudar o status.' : 'Acompanhamento das ordens por status.'">
    @can('create', App\Models\OrdemServico::class)
        <x-slot:acoes>
            <a href="{{ route('ordens.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus me-1"></i> Abrir ordem
            </a>
        </x-slot:acoes>
    @endcan

    <form method="GET" action="{{ route('quadro') }}" class="d-flex flex-wrap justify-content-end gap-2 mb-3" role="search">
        @if ($mecanicos->isNotEmpty())
            <select name="mecanico_id" class="form-select w-auto" aria-label="Mecânico">
                <option value="">Todos os mecânicos</option>
                @foreach ($mecanicos as $id => $nome)
                    <option value="{{ Mecanico::codigoDe($id) }}" @selected(request('mecanico_id') === Mecanico::codigoDe($id))>{{ $nome }}</option>
                @endforeach
            </select>
        @endif

        <input type="search" name="busca" value="{{ request('busca') }}" class="form-control w-auto"
               placeholder="Número, placa ou cliente" aria-label="Número, placa ou cliente">

        <button type="submit" class="btn btn-outline-primary">
            <i class="fa-solid fa-filter me-1"></i> Filtrar
        </button>

        @if (request()->query())
            <a href="{{ route('quadro') }}" class="btn btn-link">Limpar</a>
        @endif
    </form>

    <div class="quadro" data-quadro>
        @foreach ($colunas as ['status' => $status, 'total' => $total, 'ordens' => $ordens])
            <section class="quadro-coluna" aria-labelledby="coluna-{{ $status->value }}">
                <header class="quadro-titulo border-{{ $status->cor() }}">
                    <h2 class="h6 mb-0" id="coluna-{{ $status->value }}">
                        <i class="fa-solid {{ $status->icone() }} text-{{ $status->cor() }} me-2" aria-hidden="true"></i>{{ $status->rotulo() }}
                    </h2>
                    <span class="badge rounded-pill bg-body text-body border" data-contador="{{ $status->value }}">{{ $total }}</span>
                </header>

                <div class="quadro-lista" data-coluna="{{ $status->value }}">
                    {{-- O CSS esconde esta frase quando a coluna tem cartões. --}}
                    <p class="quadro-vazio">Nenhuma ordem aqui.</p>

                    @foreach ($ordens as $ordem)
                        @include('quadro._cartao')
                    @endforeach
                </div>

                @if (! $status->estaAberta() && $total > $ordens->count())
                    <a href="{{ route('ordens.index', ['status' => $status->value]) }}" class="small text-center pb-2">
                        Ver todas na lista
                    </a>
                @endif
            </section>
        @endforeach
    </div>

    {{-- Cancelar exige um motivo: esta janela pergunta. --}}
    <div class="modal fade" id="modal-motivo" tabindex="-1" aria-labelledby="modal-motivo-titulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title h5" id="modal-motivo-titulo">Cancelar a ordem</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <label for="motivo" class="form-label">Motivo do cancelamento</label>
                    <textarea id="motivo" class="form-control" rows="3" maxlength="255"></textarea>
                    <div class="invalid-feedback">Explique o motivo do cancelamento.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Voltar</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fa-solid fa-ban me-1"></i> Cancelar ordem
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="toast-container position-fixed bottom-0 end-0 p-3" data-avisos aria-live="polite"></div>
</x-layout>
