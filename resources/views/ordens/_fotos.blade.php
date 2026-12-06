@use('App\Enums\MomentoDaFoto')

<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center gap-2">
        <span>Fotos <span class="badge bg-body-secondary text-body border">{{ $ordem->fotos->count() }}</span></span>
        @can('enviarFotos', $ordem)
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modal-foto">
                <i class="fa-solid fa-camera me-1"></i> Enviar fotos
            </button>
        @endcan
    </div>

    @if ($ordem->fotos->isEmpty())
        <x-vazio icone="fa-camera" class="py-4">
            Nenhuma foto ainda. Fotografe o carro na entrada: é a prova do estado em que ele chegou.
        </x-vazio>
    @else
        <div class="card-body">
            <div class="row g-3">
                @foreach ($ordem->fotos as $foto)
                    <div class="col-6 col-md-4">
                        <figure class="foto-os mb-0">
                            <a href="{{ route('ordens.fotos.show', [$ordem, $foto]) }}" target="_blank" rel="noopener">
                                {{-- loading=lazy: a imagem só é pedida quando a pessoa rola até ela. --}}
                                <img src="{{ route('ordens.fotos.show', [$ordem, $foto]) }}" loading="lazy"
                                     alt="{{ $foto->legenda ?: 'Foto ' . Str::lower($foto->momento->rotulo()) }}">
                            </a>
                            <span class="badge text-bg-{{ $foto->momento->cor() }} foto-os-selo">{{ $foto->momento->rotulo() }}</span>
                            <figcaption class="small mt-1">
                                @if ($foto->legenda)
                                    <div class="texto-livre">{{ $foto->legenda }}</div>
                                @endif
                                <span class="text-body-secondary">
                                    {{ $foto->created_at->format('d/m/Y H:i') }}
                                    @can('verBastidores', $ordem)
                                        · {{ $foto->enviadaPor->name }}
                                    @endcan
                                </span>
                                @can('excluirFotos', $ordem)
                                    <x-botao-excluir :rota="route('ordens.fotos.destroy', [$ordem, $foto])"
                                                     mensagem="Remover esta foto? Ela não volta." />
                                @endcan
                            </figcaption>
                        </figure>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

@can('enviarFotos', $ordem)
    <x-modal id="modal-foto" titulo="Enviar fotos" :acao="route('ordens.fotos.store', $ordem)" botao="Enviar"
             icone="fa-camera" :arquivos="true">
        <div class="mb-3">
            <label for="fotos" class="form-label">Fotos (JPG, PNG ou WEBP, até 5 por vez)</label>
            {{-- capture: no celular, oferece a câmera. Em computador é ignorado. --}}
            <input type="file" id="fotos" name="fotos[]" multiple accept="image/jpeg,image/png,image/webp"
                   capture="environment" @class(['form-control', 'is-invalid' => $errors->has('fotos') || $errors->has('fotos.*')])>
            @foreach ($errors->get('fotos') as $mensagem)
                <div class="invalid-feedback">{{ $mensagem }}</div>
            @endforeach
            @foreach ($errors->get('fotos.*') as $mensagens)
                @foreach (array_unique($mensagens) as $mensagem)
                    <div class="invalid-feedback">{{ $mensagem }}</div>
                @endforeach
            @endforeach
        </div>
        <x-selecao nome="momento" rotulo="Quando foi tirada" :opcoes="MomentoDaFoto::opcoes()" valor="entrada" />
        <x-campo nome="legenda" rotulo="Legenda (opcional)" maxlength="120" placeholder="Ex.: arranhão na porta esquerda" />
    </x-modal>
@endcan
