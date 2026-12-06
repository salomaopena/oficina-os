<x-layout titulo="Novo veículo">
    <div class="card">
        <div class="card-body">
            {{-- enctype: sem ele o arquivo NÃO é enviado. --}}
            <form method="POST" action="{{ route('veiculos.store') }}" enctype="multipart/form-data" novalidate>
                @include('veiculos._form')
            </form>
        </div>
    </div>
</x-layout>
