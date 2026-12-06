<div class="card mt-3">
    <div class="card-header">
        <i class="fa-solid fa-car me-2"></i>Meus carros na oficina
    </div>
    <ul class="list-group list-group-flush">
        @forelse ($meusCarros as $ordem)
            <li class="list-group-item">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                    <span>
                        <a href="{{ route('ordens.show', $ordem) }}" class="fw-bold">OS {{ $ordem->id }}</a>
                        · {{ $ordem->veiculo->identificacao }}
                    </span>
                    <x-moeda :valor="$ordem->total" />
                </div>
                <x-fluxo-status :status="$ordem->status" />
            </li>
        @empty
            <li class="list-group-item"><x-vazio icone="fa-car">Você ainda não tem ordens de serviço.</x-vazio></li>
        @endforelse
    </ul>
</div>
