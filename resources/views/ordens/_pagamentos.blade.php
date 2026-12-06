@use('App\Enums\FormaPagamento')

@php
    $saldo = $ordem->saldo();
    $situacao = $ordem->situacaoDoPagamento();
@endphp

<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center gap-2">
        <span>Pagamentos <x-situacao-pagamento :situacao="$situacao" class="ms-1" /></span>
        @can('receber', $ordem)
            @if ($saldo > 0 && $ordem->status !== App\Enums\StatusOs::Cancelada)
                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#modal-pagamento">
                    <i class="fa-solid fa-hand-holding-dollar me-1"></i> Receber
                </button>
            @endif
        @endcan
    </div>

    <div class="card-body border-bottom py-3">
        <div class="row text-center g-2">
            <div class="col-4"><div class="small text-body-secondary">Total</div><div class="fw-semibold"><x-moeda :valor="$ordem->total" /></div></div>
            <div class="col-4"><div class="small text-body-secondary">Pago</div><div class="fw-semibold text-success"><x-moeda :valor="$ordem->totalPago()" /></div></div>
            <div class="col-4"><div class="small text-body-secondary">Saldo</div><div class="fw-semibold"><x-moeda :valor="max($saldo, 0)" /></div></div>
        </div>
    </div>

    <ul class="list-group list-group-flush">
        @forelse ($ordem->pagamentos as $pagamento)
            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                <div>
                    <span class="fw-medium"><x-moeda :valor="$pagamento->valor" /></span>
                    <span class="text-body-secondary">· {{ $pagamento->forma->rotulo() }} · {{ $pagamento->pago_em->format('d/m/Y') }}</span>
                    @if ($pagamento->observacao)
                        <div class="small text-body-secondary texto-livre">{{ $pagamento->observacao }}</div>
                    @endif
                    @can('verBastidores', $ordem)
                        <div class="small text-body-secondary">recebido por {{ $pagamento->recebidoPor->name }}</div>
                    @endcan
                </div>
                @can('estornar', $ordem)
                    <form method="POST" action="{{ route('ordens.pagamentos.destroy', [$ordem, $pagamento]) }}"
                          data-confirmar="Estornar este pagamento de R$ {{ number_format($pagamento->valor, 2, ',', '.') }}?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Estornar" aria-label="Estornar">
                            <i class="fa-solid fa-rotate-left"></i>
                        </button>
                    </form>
                @endcan
            </li>
        @empty
            <li class="list-group-item"><x-vazio icone="fa-wallet">Nenhum pagamento registrado.</x-vazio></li>
        @endforelse
    </ul>
</div>

@can('receber', $ordem)
    <x-modal id="modal-pagamento" titulo="Receber pagamento" :acao="route('ordens.pagamentos.store', $ordem)"
             botao="Registrar" icone="fa-hand-holding-dollar" cor="success">
        <x-campo nome="valor" rotulo="Valor (R$)" inputmode="decimal" placeholder="0,00"
                 :valor="number_format(max($saldo, 0), 2, ',', '.')" />
        <x-selecao nome="forma" rotulo="Forma de pagamento" :opcoes="FormaPagamento::opcoes()" valor="pix" />
        <x-campo nome="pago_em" rotulo="Data" tipo="date" :valor="today()->toDateString()" max="{{ today()->toDateString() }}" />
        <x-campo nome="observacao" rotulo="Observação (opcional)" />
    </x-modal>
@endcan
