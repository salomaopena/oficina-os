@php
    // Equipe e mecânico responsável veem tudo; o cliente vê só o andamento.
    $bastidores = auth()->user()->can('verBastidores', $ordem);
    $registros = $bastidores ? $ordem->historico : $ordem->historico->reject->ehAnotacao();
@endphp

<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center gap-2">
        {{ $bastidores ? 'Histórico' : 'Andamento' }}
        @can('anotar', $ordem)
            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-anotacao">
                <i class="fa-solid fa-note-sticky me-1"></i> Anotar
            </button>
        @endcan
    </div>
    <ul class="list-group list-group-flush">
        @forelse ($registros as $registro)
            <li class="list-group-item">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <span>
                        @if ($registro->ehAnotacao())
                            <span class="badge bg-body-secondary text-body border"><i class="fa-solid fa-note-sticky me-1"></i>Anotação</span>
                        @else
                            @if ($registro->status_anterior)
                                <x-status-os :status="$registro->status_anterior" />
                                <i class="fa-solid fa-arrow-right mx-1" aria-label="para"></i>
                            @endif
                            <x-status-os :status="$registro->status_novo" />
                        @endif
                    </span>
                    <small class="text-body-secondary">
                        {{ $registro->created_at->format('d/m/Y H:i') }}
                        @if ($bastidores)
                            · {{ $registro->user?->name ?? 'Sistema' }}
                        @endif
                    </small>
                </div>
                @if ($bastidores && $registro->observacao)
                    <div class="mt-1">{{ $registro->observacao }}</div>
                @endif
            </li>
        @empty
            <li class="list-group-item text-body-secondary">Nenhum registro.</li>
        @endforelse
    </ul>
</div>

@can('anotar', $ordem)
    <x-modal id="modal-anotacao" titulo="Nova anotação" :acao="route('ordens.anotacoes', $ordem)"
             botao="Anotar" icone="fa-plus">
        <x-campo nome="anotacao" rotulo="Anotação interna (o cliente não vê)" maxlength="255" />
    </x-modal>
@endcan
