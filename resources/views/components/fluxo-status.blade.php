@use('App\Enums\StatusOs')
@props(['status'])

@php
    // O caminho normal de uma ordem. "Cancelada" é um desvio.
    $caminho = [StatusOs::Pendente, StatusOs::EmAndamento, StatusOs::Concluida];
    $posicao = array_search($status, $caminho, true);
@endphp

@if ($status === StatusOs::Cancelada)
    <div class="alert alert-danger mb-0">
        <i class="fa-solid {{ $status->icone() }} me-2"></i>Ordem cancelada
    </div>
@else
    <ol class="fluxo-status list-unstyled d-flex mb-0">
        @foreach ($caminho as $indice => $etapa)
            <li @class(['flex-fill text-center', 'feita' => $indice <= $posicao, 'text-body-secondary' => $indice > $posicao])
                @if ($indice === $posicao) aria-current="step" @endif>
                <span class="marcador"><i class="fa-solid {{ $etapa->icone() }}"></i></span>
                <div class="small">{{ $etapa->rotulo() }}</div>
            </li>
        @endforeach
    </ol>
@endif
