<x-layout titulo="Novo usuário">
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('usuarios.store') }}" novalidate>
                @include('usuarios._form')
            </form>
        </div>
    </div>
</x-layout>
