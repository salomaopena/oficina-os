<x-layout titulo="Editar cliente">
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('clientes.update', $cliente) }}" novalidate>
                @method('PUT')
                @include('clientes._form')
            </form>
        </div>
    </div>
</x-layout>
