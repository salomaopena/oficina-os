@use('Illuminate\Support\Number')

<x-layout :titulo="'OS ' . $ordem->id">
    <div class="card mb-3">
        <div class="card-body">
            <x-fluxo-status :status="$ordem->status" />
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Cliente</dt>
                <dd class="col-sm-9">{{ $ordem->cliente->user->name }}</dd>

                <dt class="col-sm-3">Veículo</dt>
                <dd class="col-sm-9">{{ $ordem->veiculo->descricao }} - {{ $ordem->veiculo->placa }}</dd>

                <dt class="col-sm-3">Mecânico responsável</dt>
                <dd class="col-sm-9">{{ $ordem->mecanico->user->name }} <span class="text-body-secondary">({{ $ordem->mecanico->especialidade->nome }})</span></dd>

                @if ($ordem->apoio->isNotEmpty())
                    <dt class="col-sm-3">Apoio</dt>
                    <dd class="col-sm-9">
                        @foreach ($ordem->apoio as $apoio)
                            <div>{{ $apoio->user->name }} <span class="text-body-secondary">({{ $apoio->especialidade->nome }})</span></div>
                        @endforeach
                    </dd>
                @endif

                <dt class="col-sm-3">Entrada</dt>
                <dd class="col-sm-9">{{ $ordem->data_entrada->format('d/m/Y') }}</dd>

                <dt class="col-sm-3">Saída</dt>
                <dd class="col-sm-9">{{ $ordem->data_saida?->format('d/m/Y') ?? '—' }}</dd>

                <dt class="col-sm-3">Status</dt>
                <dd class="col-sm-9"><x-status-os :status="$ordem->status" /></dd>

                <dt class="col-sm-3">Relato</dt>
                <dd class="col-sm-9 mb-0 texto-livre">{{ $ordem->observacoes ?? '—' }}</dd>
            </dl>
        </div>
    </div>

    <div class="card mb-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="text-end">Qtd.</th>
                        <th class="text-end">Preço</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($ordem->itens as $item)
                        <tr>
                            <td>{{ $item->servico->nome }}</td>
                            <td class="text-end">{{ $item->quantidade }}</td>
                            <td class="text-end">{{ Number::currency($item->preco_unitario, in: 'BRL', locale: 'pt_BR') }}</td>
                            <td class="text-end">{{ Number::currency($item->subtotal, in: 'BRL', locale: 'pt_BR') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end">Total</th>
                        <th class="text-end">{{ Number::currency($ordem->total, in: 'BRL', locale: 'pt_BR') }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="d-flex gap-2">
        <a href="{{ route('ordens.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Voltar à lista
        </a>

        @can('update', $ordem)
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-ordem">
                <i class="fa-solid fa-pen me-1"></i> Editar
            </button>
        @endcan

        {{-- Duas perguntas: esta pessoa PODE? e o status PERMITE? --}}
        @if ($ordem->status->podeMudarPara(App\Enums\StatusOs::Concluida) && auth()->user()->can('concluir', $ordem))
            <form method="POST" action="{{ route('ordens.concluir', $ordem) }}">
                @csrf
                <button type="submit" class="btn btn-success">
                    <i class="fa-solid fa-check me-1"></i> Concluir OS
                </button>
            </form>
        @endif
    </div>

    @can('update', $ordem)
        <x-modal id="modal-ordem" :titulo="'Editar OS ' . $ordem->id" :acao="route('ordens.update', $ordem)" metodo="PUT">
            <x-selecao nome="mecanico_id" rotulo="Mecânico responsável" :opcoes="$mecanicos" :valor="$ordem->mecanico_id" />
            <x-mecanicos-apoio :opcoes="$mecanicos" :valor="$ordem->apoio->pluck('id')" />
            <x-texto nome="observacoes" rotulo="Relato do cliente (opcional)" :valor="$ordem->observacoes" />
        </x-modal>
    @endcan
</x-layout>
