<x-layout :titulo="'Editar veículo ' . $veiculo->placa">
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('veiculos.update', $veiculo) }}" enctype="multipart/form-data" novalidate>
                @method('PUT')
                @include('veiculos._form')
            </form>
        </div>
    </div>
</x-layout>
