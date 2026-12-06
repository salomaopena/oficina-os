<div class="card mb-3">
    <div class="card-header">Histórico</div>
    <ul class="list-group list-group-flush">
        @forelse ($ordem->historico as $registro)
            <li class="list-group-item">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <span>
                        @if ($registro->status_anterior)
                            <x-status-os :status="$registro->status_anterior" />
                            <i class="fa-solid fa-arrow-right mx-1" aria-label="para"></i>
                        @endif
                        <x-status-os :status="$registro->status_novo" />
                    </span>
                    <small class="text-body-secondary">
                        {{ $registro->created_at->format('d/m/Y H:i') }} · {{ $registro->user?->name ?? 'Sistema' }}
                    </small>
                </div>
                @if ($registro->observacao)
                    <div class="mt-1">{{ $registro->observacao }}</div>
                @endif
            </li>
        @empty
            <li class="list-group-item text-body-secondary">Nenhum registro.</li>
        @endforelse
    </ul>
</div>
