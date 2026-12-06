@props(['rota', 'mensagem' => 'Confirma a exclusão?'])

<form method="POST" action="{{ $rota }}" class="d-inline" data-confirmar="{{ $mensagem }}">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-sm btn-outline-danger" title="Excluir" aria-label="Excluir">
        <i class="fa-solid fa-trash"></i>
    </button>
</form>
