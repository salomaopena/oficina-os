<x-layout :titulo="'Editar mecânico: ' . $mecanico->user->name">
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('mecanicos.update', $mecanico) }}" novalidate>
                @method('PUT')
                @include('mecanicos._form')
            </form>
        </div>
    </div>
</x-layout>
