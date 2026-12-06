@use('Illuminate\Support\Number')

@php
    $periodo = ['de' => $relatorio->inicio->toDateString(), 'ate' => $relatorio->fim->toDateString()];
    $atalhos = [
        'Este mês' => [today()->startOfMonth(), today()],
        'Mês passado' => [today()->startOfMonth()->subMonth(), today()->startOfMonth()->subDay()],
        'Este ano' => [today()->startOfYear(), today()],
    ];
@endphp

<x-layout titulo="Relatórios"
          :subtitulo="'Ordens concluídas de ' . $relatorio->inicio->format('d/m/Y') . ' a ' . $relatorio->fim->format('d/m/Y')">
    <x-slot:acoes>
        <button type="button" class="btn btn-outline-primary" data-imprimir>
            <i class="fa-solid fa-print me-1"></i> Imprimir
        </button>
        <a href="{{ route('relatorios.exportar', $periodo) }}" class="btn btn-primary">
            <i class="fa-solid fa-file-csv me-1"></i> Exportar CSV
        </a>
    </x-slot:acoes>

    <div class="nao-imprimir">
        <x-alertas-de-validacao />

        <div class="card mb-3">
            <div class="card-body d-flex flex-wrap align-items-end justify-content-between gap-3">
                <form method="GET" action="{{ route('relatorios.index') }}" class="d-flex flex-wrap align-items-end gap-2">
                    <div>
                        <label for="de" class="form-label">De</label>
                        <input type="date" id="de" name="de" value="{{ $periodo['de'] }}" class="form-control">
                    </div>
                    <div>
                        <label for="ate" class="form-label">Até</label>
                        <input type="date" id="ate" name="ate" value="{{ $periodo['ate'] }}" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="fa-solid fa-filter me-1"></i> Aplicar
                    </button>
                </form>

                <div class="d-flex flex-wrap gap-2">
                    @foreach ($atalhos as $rotulo => [$de, $ate])
                        <a href="{{ route('relatorios.index', ['de' => $de->toDateString(), 'ate' => $ate->toDateString()]) }}"
                           class="btn btn-sm btn-outline-secondary">{{ $rotulo }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <x-card-indicador titulo="Faturamento" icone="fa-sack-dollar" cor="success"
                              :valor="Number::currency($resumo['total'], in: 'BRL', locale: 'pt_BR', precision: 0)" />
        </div>
        <div class="col-6 col-xl-3">
            <x-card-indicador titulo="Ordens concluídas" :valor="$resumo['quantidade']" icone="fa-circle-check" />
        </div>
        <div class="col-6 col-xl-3">
            <x-card-indicador titulo="Ticket médio" icone="fa-receipt"
                              :valor="Number::currency($resumo['ticketMedio'], in: 'BRL', locale: 'pt_BR', precision: 0)" />
        </div>
        <div class="col-6 col-xl-3">
            <x-card-indicador titulo="Canceladas" :valor="$resumo['canceladas']" icone="fa-ban" cor="danger" />
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header">Recebido no período <span class="text-body-secondary fw-normal">(pela data do pagamento)</span></div>
        <div class="card-body d-flex flex-wrap align-items-center gap-4">
            <div>
                <div class="text-body-secondary small fw-medium">Entrou no caixa</div>
                <div class="fs-4 fw-semibold"><x-moeda :valor="$recebido['total']" /></div>
            </div>
            @forelse ($recebido['porForma'] as $linha)
                <div>
                    <div class="text-body-secondary small">{{ $linha['forma'] }}</div>
                    <div><x-moeda :valor="$linha['total']" /></div>
                </div>
            @empty
                <span class="text-body-secondary">Nenhum pagamento no período.</span>
            @endforelse
        </div>
        <div class="card-footer small text-body-secondary">
            Faturamento é o que foi concluído; recebido é o que foi pago. Podem diferir: o cliente paga depois, ou em parcelas.
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">Por mecânico</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Mecânico</th>
                                <th class="text-end">Ordens</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Parte</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($porMecanico as $linha)
                                @php($parte = $resumo['total'] > 0 ? round($linha['total'] / $resumo['total'] * 100) : 0)
                                <tr>
                                    <td>{{ $linha['nome'] }}</td>
                                    <td class="text-end">{{ $linha['quantidade'] }}</td>
                                    <td class="text-end text-nowrap"><x-moeda :valor="$linha['total']" /></td>
                                    <td class="text-end">{{ $parte }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="4"><x-vazio icone="fa-chart-column">Nada concluído no período.</x-vazio></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer small text-body-secondary">
                    Uma ordem com mais de um mecânico conta para cada um deles. Por isso as linhas
                    podem somar mais que o total do período.
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">Serviços e peças que mais renderam</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="text-end">Qtd.</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($itens as $item)
                                <tr>
                                    <td>{{ $item->servico->nome }}</td>
                                    <td class="text-end">{{ $item->quantidade }}</td>
                                    <td class="text-end text-nowrap"><x-moeda :valor="$item->total" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="3"><x-vazio icone="fa-boxes-stacked">Nada vendido no período.</x-vazio></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header">Mão de obra por mecânico <span class="text-body-secondary fw-normal">(quem executou, item por item)</span></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Mecânico</th>
                        <th class="text-end">Serviços</th>
                        <th class="text-end">Mão de obra</th>
                        <th class="text-end">Comissão ({{ rtrim(rtrim(number_format(config('oficina.comissao'), 2, ',', ''), '0'), ',') }}%)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($produtividade as $linha)
                        <tr>
                            <td>{{ $linha['nome'] }}</td>
                            <td class="text-end">{{ $linha['itens'] }}</td>
                            <td class="text-end text-nowrap"><x-moeda :valor="$linha['total']" /></td>
                            <td class="text-end text-nowrap">
                                @if (! is_null($linha['comissao']))
                                    <x-moeda :valor="$linha['comissao']" />
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-vazio icone="fa-wrench">Nenhum serviço concluído no período.</x-vazio></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer small text-body-secondary">
            Cada serviço tem um só executor: aqui as linhas somam o total de mão de obra do período, sem repetir.
        </div>
    </div>
</x-layout>
