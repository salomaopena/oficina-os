@foreach (['sucesso' => ['alert-success', 'fa-circle-check'], 'erro' => ['alert-danger', 'fa-circle-exclamation']] as $chave => [$classe, $icone])
    @if (session($chave))
        <div class="alert {{ $classe }} alert-dismissible fade show" role="alert">
            <i class="fa-solid {{ $icone }} me-2"></i>{{ session($chave) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    @endif
@endforeach
