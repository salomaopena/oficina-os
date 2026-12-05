@use('Illuminate\Support\Number')

<x-layout :titulo="'OS ' . $ordem['numero']">
    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Cliente</dt>
                <dd class="col-sm-9">{{ $ordem['cliente'] }}</dd>

                <dt class="col-sm-3">Veículo</dt>
                <dd class="col-sm-9">{{ $ordem['veiculo'] }} - {{ $ordem['placa'] }}</dd>

                <dt class="col-sm-3">Mecânico</dt>
                <dd class="col-sm-9">{{ $ordem['mecanico'] }}</dd>

                <dt class="col-sm-3">Status</dt>
                <dd class="col-sm-9"><x-status-os :status="$ordem['status']" /></dd>

                <dt class="col-sm-3">Total</dt>
                <dd class="col-sm-9 mb-0">{{ Number::currency($ordem['total'], in: 'BRL', locale: 'pt_BR') }}</dd>
            </dl>
        </div>
    </div>

    <div class="d-flex gap-2">
        <a href="{{ route('ordens.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Voltar à lista
        </a>

        <form method="POST" action="{{ route('ordens.concluir', $ordem['numero']) }}">
            @csrf
            <button type="submit" class="btn btn-success">
                <i class="fa-solid fa-check me-1"></i> Concluir OS
            </button>
        </form>
    </div>
</x-layout>
