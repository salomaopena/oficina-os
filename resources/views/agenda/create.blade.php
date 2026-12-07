<x-layout titulo="Marcar horário">
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('agenda.store') }}" novalidate>
                @csrf

                <div class="row">
                    <div class="col-md-6">
                        <x-busca-cliente :cliente="$cliente" />
                    </div>
                    <div class="col-md-6">
                        <x-selecao nome="veiculo_id" rotulo="Veículo" :opcoes="$veiculos" :valor="$veiculoId ?: null"
                                   data-depende-de="cliente_id"
                                   data-url="{{ route('clientes.veiculos', '__ID__') }}" />
                    </div>
                    <div class="col-md-6">
                        <x-campo nome="dia" rotulo="Dia" tipo="date" :valor="$dia->toDateString()" min="{{ today()->toDateString() }}" />
                    </div>
                    <div class="col-md-6">
                        <x-selecao nome="hora" rotulo="Horário" :opcoes="$horas" />
                    </div>
                </div>

                <x-campo nome="motivo" rotulo="O que o cliente precisa" maxlength="200" placeholder="Ex.: barulho na suspensão, revisão dos 30 mil km" />

                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-calendar-check me-1"></i> Marcar
                </button>
                <a href="{{ route('agenda.index', ['dia' => $dia->toDateString()]) }}" class="btn btn-outline-secondary">Cancelar</a>
            </form>
        </div>
    </div>
</x-layout>
