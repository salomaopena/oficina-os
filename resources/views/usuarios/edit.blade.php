<x-layout :titulo="'Editar usuário: ' . $usuario->name">
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('usuarios.update', $usuario) }}" novalidate>
                @method('PUT')
                @include('usuarios._form')
            </form>
        </div>
    </div>
</x-layout>
