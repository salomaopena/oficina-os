<x-layout titulo="Editar serviço ou peça">
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('servicos.update', $servico) }}" novalidate>
                @method('PUT')
                @include('servicos._form')
            </form>
        </div>
    </div>
</x-layout>
