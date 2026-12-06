{{-- Uma só tela para especialidades e habilidades: muda o título, a rota e a lista. --}}
<x-layout :titulo="$titulo">
    <div class="d-flex flex-wrap gap-2 mb-3">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-competencia">
            <i class="fa-solid fa-plus me-1"></i> Adicionar
        </button>
        <a href="{{ route('mecanicos.index') }}" class="btn btn-outline-secondary">Voltar aos mecânicos</a>
    </div>

    <div class="card">
        <ul class="list-group list-group-flush">
            @forelse ($itens as $item)
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <span>
                        {{ $item->nome }}
                        <span class="badge text-bg-secondary" title="Mecânicos">{{ $item->mecanicos_count }}</span>
                    </span>
                    <x-botao-excluir :rota="route($rota . '.destroy', $item)" :mensagem="'Excluir ' . $item->nome . '?'" />
                </li>
            @empty
                <li class="list-group-item text-body-secondary">Nada cadastrado.</li>
            @endforelse
        </ul>
    </div>

    <x-modal id="modal-competencia" :titulo="'Adicionar em ' . $titulo" :acao="route($rota . '.store')"
             botao="Adicionar" icone="fa-plus">
        <x-campo nome="nome" rotulo="Novo nome" />
    </x-modal>
</x-layout>
