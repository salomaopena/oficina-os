<x-layout titulo="Abrir ordem de serviço">
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('ordens.store') }}" novalidate>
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
                    <div class="col-md-8">
                        <x-selecao nome="mecanico_id" rotulo="Mecânico responsável" :opcoes="$mecanicos" />
                    </div>
                    <div class="col-md-4">
                        <x-campo nome="data_entrada" rotulo="Data de entrada" tipo="date"
                                 :valor="today()->toDateString()" max="{{ today()->toDateString() }}" />
                    </div>
                </div>

                <x-mecanicos-apoio :opcoes="$mecanicos" />

                <x-texto nome="observacoes" rotulo="Relato do cliente (opcional)" />

                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-clipboard-check me-1"></i> Abrir ordem
                </button>
                <a href="{{ route('ordens.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </form>
        </div>
    </div>
</x-layout>
