@use('Illuminate\Support\Number')

<x-layout titulo="Contas a receber" subtitulo="Ordens concluídas com saldo em aberto, as mais antigas primeiro">
    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <x-card-indicador titulo="Total a receber" icone="fa-hand-holding-dollar" cor="warning"
                              :valor="Number::currency($resumo['total'], in: 'BRL', locale: 'pt_BR', precision: 0)" />
        </div>
        <div class="col-6 col-xl-3">
            <x-card-indicador titulo="Ordens em aberto" :valor="$resumo['quantidade']" icone="fa-file-invoice-dollar" />
        </div>
        <div class="col-12 col-xl-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-wrap justify-content-between gap-3">
                    @foreach ($resumo['faixas'] as $rotulo => $valor)
                        <div>
                            <div class="text-body-secondary small fw-medium">{{ $rotulo }}</div>
                            <div @class(['fs-5 fw-semibold', 'text-danger' => $loop->last && $valor > 0])><x-moeda :valor="$valor" /></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xxl-8">
            <div class="card h-100">
                <div class="card-header">Ordens com saldo</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>OS</th>
                                <th>Cliente</th>
                                <th>Saída</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Falta</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($ordens as $ordem)
                                @php($dias = $contas->diasDeAtraso($ordem))
                                <tr>
                                    <td><a href="{{ route('ordens.show', $ordem) }}">#{{ $ordem->id }}</a></td>
                                    <td>{{ $ordem->cliente->user->name }}<div class="small text-body-secondary">{{ $ordem->veiculo->placa }}</div></td>
                                    <td class="text-nowrap">
                                        {{ $ordem->data_saida->format('d/m/Y') }}
                                        <span @class(['small', 'text-danger' => $dias > 60, 'text-body-secondary' => $dias <= 60])>há {{ $dias }} {{ $dias === 1 ? 'dia' : 'dias' }}</span>
                                    </td>
                                    <td class="text-end text-nowrap"><x-moeda :valor="$ordem->total" /></td>
                                    <td class="text-end text-nowrap fw-semibold"><x-moeda :valor="$ordem->em_aberto" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><x-vazio icone="fa-circle-check">Ninguém está devendo.</x-vazio></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xxl-4">
            <div class="card h-100">
                <div class="card-header">Quem mais deve</div>
                <ul class="list-group list-group-flush">
                    @forelse ($porCliente as $linha)
                        <li class="list-group-item d-flex justify-content-between gap-2">
                            <span>{{ $linha['cliente'] }} <span class="small text-body-secondary">({{ $linha['ordens'] }})</span></span>
                            <span class="text-nowrap"><x-moeda :valor="$linha['total']" /></span>
                        </li>
                    @empty
                        <li class="list-group-item text-body-secondary">Ninguém.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-layout>
