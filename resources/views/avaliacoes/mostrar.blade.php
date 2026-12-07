<!DOCTYPE html>
<html lang="pt-BR">
<x-cabeca titulo="Avalie o atendimento" :privada="true" />
<body class="bg-body-tertiary">
    <main class="container py-4 py-md-5" style="max-width: 640px">
        <div class="d-flex align-items-center gap-3 mb-4">
            <span class="logo"><i class="fa-solid fa-screwdriver-wrench"></i></span>
            <div>
                <div class="fw-bold">{{ config('oficina.nome') }}</div>
                <small class="text-body-secondary">{{ config('oficina.telefone') }}</small>
            </div>
        </div>

        <x-alertas />

        <div class="card">
            <div class="card-body">
                <h1 class="h4">Como foi o atendimento?</h1>
                {{-- Só o primeiro nome e o carro: o link é a única credencial, mostramos o mínimo. --}}
                <p class="text-body-secondary">
                    Olá, {{ $ordem->cliente->user->primeiro_nome }}. Conte como foi o serviço no seu {{ $ordem->veiculo->descricao }}.
                </p>

                @if (! $concluida)
                    <p class="mb-0"><i class="fa-solid fa-hourglass-half me-1"></i> Esta ordem ainda não foi concluída. Volte quando o serviço terminar.</p>
                @elseif ($avaliacao)
                    <div class="text-center py-3">
                        <x-estrelas :nota="$avaliacao->nota" class="fs-2" />
                        <p class="fw-semibold mt-2 mb-1">Você avaliou em {{ $avaliacao->created_at->format('d/m/Y') }}. Obrigado!</p>
                        @if ($avaliacao->comentario)
                            <p class="text-body-secondary texto-livre mb-0">{{ $avaliacao->comentario }}</p>
                        @endif
                    </div>
                @else
                    <form method="POST" action="{{ $acao }}" novalidate>
                        @csrf

                        <fieldset class="mb-3">
                            <legend class="form-label">Sua nota</legend>
                            <div class="estrelas-escolha">
                                @foreach (range(5, 1) as $n)
                                    <input type="radio" id="nota-{{ $n }}" name="nota" value="{{ $n }}" @checked((int) old('nota') === $n)>
                                    <label for="nota-{{ $n }}" title="{{ $n }} {{ $n === 1 ? 'estrela' : 'estrelas' }}">
                                        <i class="fa-solid fa-star" aria-hidden="true"></i>
                                        <span class="visually-hidden">{{ $n }} {{ $n === 1 ? 'estrela' : 'estrelas' }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('nota')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </fieldset>

                        <div class="mb-3">
                            <label for="comentario" class="form-label">Quer deixar um comentário? (opcional)</label>
                            <textarea id="comentario" name="comentario" rows="4" maxlength="1000"
                                      class="form-control @error('comentario') is-invalid @enderror">{{ old('comentario') }}</textarea>
                            @error('comentario')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <i class="fa-solid fa-paper-plane me-1"></i> Enviar avaliação
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <p class="text-center small text-body-secondary mt-4 mb-0">Este link é só seu. Não o encaminhe.</p>
    </main>
</body>
</html>
