<x-layout :titulo="'Editar usuário: ' . $usuario->name">
    <div class="mb-3">
        <a href="{{ route('usuarios.permissoes.edit', $usuario) }}" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-key me-1"></i> Privilégios desta pessoa
        </a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('usuarios.update', $usuario) }}" novalidate>
                @method('PUT')
                @include('usuarios._form')
            </form>
        </div>
    </div>
</x-layout>
