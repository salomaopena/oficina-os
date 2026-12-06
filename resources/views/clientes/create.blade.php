<x-layout titulo="Novo cliente">
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('clientes.store') }}" novalidate>
                @include('clientes._form')
            </form>
        </div>
    </div>
</x-layout>
