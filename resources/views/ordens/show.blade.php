<x-layout :titulo="'OS ' . $ordem->id"
          :subtitulo="$ordem->cliente->user->name . ' · aberta em ' . $ordem->data_entrada->format('d/m/Y')">
    <x-slot:acoes>
        <a href="{{ route('ordens.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Voltar à lista
        </a>

        <a href="{{ route('ordens.pdf', $ordem) }}" class="btn btn-outline-primary" target="_blank" rel="noopener">
            <i class="fa-solid fa-print me-1"></i> PDF
        </a>

        @can('update', $ordem)
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-ordem">
                <i class="fa-solid fa-pen me-1"></i> Editar
            </button>
        @endcan
    </x-slot:acoes>

    <div class="card mb-3">
        <div class="card-body py-4">
            <x-fluxo-status :status="$ordem->status" />
        </div>
    </div>

    <div class="row g-3">
        {{-- No celular a ficha vem primeiro; em telas grandes vai para a direita. --}}
        <div class="col-xl-4 order-xl-2">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    Ficha da ordem
                    <x-status-os :status="$ordem->status" />
                </div>
                <div class="card-body">
                    <dl class="ficha mb-0">
                        <dt>Veículo</dt>
                        <dd>
                            <x-placa :placa="$ordem->veiculo->placa" class="me-1" />
                            {{-- Só vira link para quem pode abrir a página do veículo. --}}
                            @if (! $ordem->veiculo->trashed() && auth()->user()->can('view', $ordem->veiculo))
                                <a href="{{ route('veiculos.show', $ordem->veiculo) }}">{{ $ordem->veiculo->descricao }}</a>
                            @else
                                {{ $ordem->veiculo->descricao }}
                            @endif
                        </dd>

                        <dt>Cliente</dt>
                        <dd><x-avatar :usuario="$ordem->cliente->user" class="me-1" /> {{ $ordem->cliente->user->name }}</dd>

                        <dt>Mecânico responsável</dt>
                        <dd>
                            <x-avatar :usuario="$ordem->mecanico->user" class="me-1" />
                            {{ $ordem->mecanico->user->name }}
                            <span class="text-body-secondary">({{ $ordem->mecanico->especialidade->nome }})</span>
                        </dd>

                        @if ($ordem->apoio->isNotEmpty())
                            <dt>Apoio</dt>
                            @foreach ($ordem->apoio as $apoio)
                                <dd class="mb-1">
                                    <x-avatar :usuario="$apoio->user" class="me-1" />
                                    {{ $apoio->user->name }}
                                    <span class="text-body-secondary">({{ $apoio->especialidade->nome }})</span>
                                </dd>
                            @endforeach
                        @endif

                        <dt>Entrada</dt>
                        <dd>{{ $ordem->data_entrada->format('d/m/Y') }}</dd>

                        <dt>Saída</dt>
                        <dd>{{ $ordem->data_saida?->format('d/m/Y') ?? '—' }}</dd>

                        <dt>Relato</dt>
                        <dd class="texto-livre mb-0">{{ $ordem->observacoes ?? '—' }}</dd>
                    </dl>
                </div>
            </div>

            @include('ordens._status')
        </div>

        <div class="col-xl-8 order-xl-1">
            @include('ordens._itens')

            @can('verPagamentos', $ordem)
                @include('ordens._pagamentos')
            @endcan

            @can('verOrcamento', $ordem)
                @include('ordens._orcamento')
            @endcan

            @if (auth()->user()->pode(\App\Enums\Permissao::AvaliacoesVer))
                @include('ordens._avaliacao')
            @endif

            @include('ordens._fotos')

            @include('ordens._historico')
        </div>
    </div>

    @can('update', $ordem)
        <x-modal id="modal-ordem" :titulo="'Editar OS ' . $ordem->id" :acao="route('ordens.update', $ordem)" metodo="PUT">
            <x-selecao nome="mecanico_id" rotulo="Mecânico responsável" :opcoes="$mecanicos" :valor="$ordem->mecanico_id" />
            <x-mecanicos-apoio :opcoes="$mecanicos" :valor="$ordem->apoio->pluck('id')" />
            <x-texto nome="observacoes" rotulo="Relato do cliente (opcional)" :valor="$ordem->observacoes" />
        </x-modal>
    @endcan
</x-layout>
