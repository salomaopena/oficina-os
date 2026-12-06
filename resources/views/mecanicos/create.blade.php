<x-layout titulo="Novo mecânico">
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('mecanicos.store') }}" novalidate>
                <x-busca-usuario :usuario="$usuario" />

                @include('mecanicos._form')
            </form>
        </div>
    </div>
</x-layout>
