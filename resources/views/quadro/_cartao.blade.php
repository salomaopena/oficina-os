@php
    // A tela só oferece o que a Policy E o ciclo de vida permitem. O servidor confere de novo.
    $destinos = auth()->user()->can('mudarStatus', $ordem) ? $ordem->status->transicoes() : [];
    $dias = $ordem->diasNaOficina();
@endphp

<article class="cartao-os card" data-cartao
         @if ($destinos)
             data-destinos="{{ collect($destinos)->pluck('value')->implode(',') }}"
             data-url="{{ route('ordens.status', $ordem) }}"
             data-numero="{{ $ordem->id }}"
         @endif>
    <div class="card-body p-3">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
            <a href="{{ route('ordens.show', $ordem) }}" class="fw-bold text-decoration-none" draggable="false">OS {{ $ordem->id }}</a>

            @if ($destinos)
                {{-- Quem usa teclado, ou não quer arrastar, muda por este menu. --}}
                <div class="dropdown">
                    <button type="button" class="btn btn-icone btn-icone-pequeno" data-bs-toggle="dropdown"
                            aria-expanded="false" aria-label="Mover a OS {{ $ordem->id }}">
                        <i class="fa-solid fa-ellipsis"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        @foreach ($destinos as $destino)
                            <li>
                                <button type="button" class="dropdown-item" data-mover="{{ $destino->value }}">
                                    <i class="fa-solid {{ $destino->icone() }} fa-fw me-2"></i>{{ $destino->acao() }}
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <x-placa :placa="$ordem->veiculo->placa" />
        <div class="fw-medium mt-2">{{ $ordem->veiculo->descricao }}</div>
        <div class="small text-body-secondary">{{ $ordem->cliente->user->name }}</div>

        <div class="d-flex justify-content-between align-items-center gap-2 mt-3 small">
            {{-- O responsável primeiro; o apoio se sobrepõe ao lado. --}}
            @php($equipe = $ordem->equipe())
            <span class="equipe-avatares" title="Responsável: {{ $ordem->mecanico->user->name }}@if ($ordem->apoio->isNotEmpty()) · Apoio: {{ $ordem->apoio->pluck('user.name')->implode(', ') }}@endif">
                @foreach ($equipe->take(2) as $mecanico)
                    <x-avatar :usuario="$mecanico->user" />
                @endforeach
                @if ($equipe->count() > 2)
                    <span class="avatar avatar-iniciais bg-secondary" aria-hidden="true">+{{ $equipe->count() - 2 }}</span>
                @endif
                <span class="visually-hidden">Mecânicos: {{ $equipe->pluck('user.name')->implode(', ') }}</span>
            </span>

            <span class="text-body-secondary text-nowrap" title="Itens lançados">
                <i class="fa-solid fa-screwdriver-wrench me-1" aria-hidden="true"></i>{{ $ordem->itens_count }}
                <span class="visually-hidden">itens</span>
            </span>

            @if (! $ordem->status->estaAberta())
                <span class="text-body-secondary text-nowrap">saiu {{ $ordem->data_saida?->format('d/m') }}</span>
            @else
                <span @class(['text-nowrap', 'text-danger fw-semibold' => $dias > 15, 'text-body-secondary' => $dias <= 15])>
                    <i class="fa-regular fa-calendar me-1" aria-hidden="true"></i>{{ match ($dias) { 0 => 'hoje', 1 => '1 dia', default => "$dias dias" } }}
                </span>
            @endif
        </div>
    </div>
</article>
