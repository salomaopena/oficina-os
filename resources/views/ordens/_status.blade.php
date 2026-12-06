@use('App\Enums\StatusOs')

@if ($ordem->status->estaAberta() && auth()->user()->can('mudarStatus', $ordem))
    <div class="card mb-3">
        <div class="card-header">Mudar o status</div>
        <div class="card-body d-flex flex-wrap gap-2">
            {{-- Um botão por destino permitido. --}}
            @foreach ($ordem->status->transicoes() as $destino)
                @if ($destino === StatusOs::Cancelada)
                    {{-- Cancelar precisa de um motivo: abre a janela. --}}
                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modal-cancelar">
                        <i class="fa-solid {{ $destino->icone() }} me-1"></i> {{ $destino->acao() }}
                    </button>
                @else
                    <form method="POST" action="{{ route('ordens.status', $ordem) }}">
                        @csrf
                        @method('PATCH')
                        {{-- O nome e o valor do botão clicado são enviados. --}}
                        <button type="submit" name="status" value="{{ $destino->value }}" class="btn btn-success">
                            <i class="fa-solid {{ $destino->icone() }} me-1"></i> {{ $destino->acao() }}
                        </button>
                    </form>
                @endif
            @endforeach
        </div>
    </div>

    <x-modal id="modal-cancelar" :titulo="'Cancelar a OS ' . $ordem->id" :acao="route('ordens.status', $ordem)"
             metodo="PATCH" botao="Cancelar a ordem" icone="{{ StatusOs::Cancelada->icone() }}" cor="danger" fechar="Voltar">
        <input type="hidden" name="status" value="{{ StatusOs::Cancelada->value }}">
        <x-campo nome="observacao" rotulo="Motivo do cancelamento" maxlength="255" />
    </x-modal>
@endif
