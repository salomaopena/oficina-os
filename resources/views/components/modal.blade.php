@props(['id', 'titulo', 'acao', 'metodo' => 'POST', 'botao' => 'Salvar', 'icone' => 'fa-floppy-disk', 'cor' => 'primary', 'fechar' => 'Cancelar', 'arquivos' => false])

{{-- Uma janela por cima da página, para formulários curtos. O miolo ($slot) são os campos. --}}
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-titulo" aria-hidden="true"
     @if (old('_modal') === $id) data-abrir="{{ old('_acao') }}" @endif>
    <div class="modal-dialog">
        <form method="POST" action="{{ $acao }}" class="modal-content" novalidate @if ($arquivos) enctype="multipart/form-data" @endif>
            @csrf
            <input type="hidden" name="_method" value="{{ $metodo }}" @disabled($metodo === 'POST')>
            {{-- Voltam junto com os erros e dizem qual janela reabrir. --}}
            <input type="hidden" name="_modal" value="{{ $id }}">
            <input type="hidden" name="_acao" value="{{ $acao }}">

            <div class="modal-header">
                <h2 class="modal-title fs-5" id="{{ $id }}-titulo">{{ $titulo }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>

            <div class="modal-body">
                @if (old('_modal') === $id && session('erro'))
                    <div class="alert alert-danger">{{ session('erro') }}</div>
                @endif

                {{ $slot }}
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ $fechar }}</button>
                <button type="submit" class="btn btn-{{ $cor }}">
                    <i class="fa-solid {{ $icone }} me-1"></i> {{ $botao }}
                </button>
            </div>
        </form>
    </div>
</div>
