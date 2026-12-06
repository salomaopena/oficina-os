@use('App\Enums\StatusOs')

<div class="card mt-3">
    <div class="card-header">
        <i class="fa-solid fa-wrench me-2"></i>Minha fila de trabalho
    </div>
    <ul class="list-group list-group-flush">
        @forelse ($fila as $ordem)
            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <a href="{{ route('ordens.show', $ordem) }}" class="fw-bold">OS {{ $ordem->id }}</a>
                    · {{ $ordem->veiculo->identificacao }}
                    <x-status-os :status="$ordem->status" class="ms-1" />
                    @if ($ordem->mecanico_id !== auth()->user()->mecanico->id)
                        <span class="badge text-bg-info ms-1">apoio</span>
                    @endif
                    <div class="small text-body-secondary">
                        {{ $ordem->cliente->user->name }} · entrou em {{ $ordem->data_entrada->format('d/m/Y') }}
                    </div>
                </div>

                @if ($ordem->status === StatusOs::Pendente)
                    <form method="POST" action="{{ route('ordens.status', $ordem) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" name="status" value="{{ StatusOs::EmAndamento->value }}" class="btn btn-sm btn-success">
                            <i class="fa-solid fa-play me-1"></i> Iniciar
                        </button>
                    </form>
                @endif
            </li>
        @empty
            <li class="list-group-item"><x-vazio icone="fa-mug-hot">Nenhum serviço esperando por você.</x-vazio></li>
        @endforelse
    </ul>
</div>
