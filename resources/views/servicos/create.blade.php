<x-layout titulo="Novo serviço ou peça">
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('servicos.store') }}" novalidate>
                @include('servicos._form')
            </form>
        </div>
    </div>
</x-layout>
