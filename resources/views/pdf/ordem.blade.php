@use('App\Enums\StatusOs')
@use('Illuminate\Support\Number')
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>OS {{ $ordem->id }}</title>
    {{-- O DomPDF não lê o nosso Sass nem entende flexbox: CSS simples e tabelas. --}}
    <style>
        @page { margin: 1.6cm 1.5cm 2cm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1f2937; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: left; }
        h1 { margin: 0; font-size: 18px; color: #1e3a5f; }
        h2 { margin: 18px 0 6px; font-size: 11px; color: #1e3a5f; text-transform: uppercase; border-bottom: 1px solid #d5dbe5; padding-bottom: 3px; }
        .suave { color: #6b7280; }
        .direita { text-align: right; }
        .topo { border-bottom: 3px solid #f28c28; }
        .topo td { padding-bottom: 10px; }
        .numero { font-size: 22px; font-weight: bold; color: #1e3a5f; }
        .ficha td { padding: 2px 12px 2px 0; width: 50%; }
        .itens th { background: #1e3a5f; color: #fff; padding: 6px 8px; font-size: 9px; text-transform: uppercase; }
        .itens td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; }
        .itens .total td { border-bottom: 0; font-size: 13px; font-weight: bold; }
        .relato { white-space: pre-line; }
        .cancelada { margin-top: 12px; padding: 8px; border: 2px solid #c2362f; color: #c2362f; font-weight: bold; text-align: center; }
        .assinaturas { margin-top: 60px; }
        .assinaturas td { width: 50%; padding: 0 20px; text-align: center; }
        .linha { border-top: 1px solid #1f2937; padding-top: 4px; }
        .rodape { position: fixed; bottom: -1.2cm; left: 0; right: 0; text-align: center; font-size: 8px; color: #6b7280; }
    </style>
</head>
<body>
    <div class="rodape">
        Emitido em {{ now()->format('d/m/Y H:i') }} · {{ config('oficina.nome') }}
    </div>

    <table class="topo">
        <tr>
            <td>
                <h1>{{ config('oficina.nome') }}</h1>
                <div class="suave">CNPJ {{ config('oficina.documento') }}</div>
                <div class="suave">{{ config('oficina.endereco') }}</div>
                <div class="suave">{{ config('oficina.telefone') }} · {{ config('oficina.email') }}</div>
            </td>
            <td class="direita">
                <div class="suave">ORDEM DE SERVIÇO</div>
                <div class="numero">Nº {{ $ordem->id }}</div>
                <div>{{ $ordem->status->rotulo() }}</div>
            </td>
        </tr>
    </table>

    @if ($ordem->status === StatusOs::Cancelada)
        <div class="cancelada">ORDEM CANCELADA — nenhum valor é devido</div>
    @endif

    <h2>Cliente e veículo</h2>
    <table class="ficha">
        <tr>
            <td><span class="suave">Cliente:</span> {{ $ordem->cliente->user->name }}</td>
            <td><span class="suave">Veículo:</span> {{ $ordem->veiculo->descricao }} {{ $ordem->veiculo->ano }}</td>
        </tr>
        <tr>
            <td><span class="suave">CPF/CNPJ:</span> {{ $ordem->cliente->documento ?? '—' }}</td>
            <td><span class="suave">Placa:</span> {{ $ordem->veiculo->placa }}</td>
        </tr>
        <tr>
            <td><span class="suave">Telefone:</span> {{ $ordem->cliente->user->telefone ?? '—' }}</td>
            <td><span class="suave">Quilometragem:</span> {{ Number::format($ordem->veiculo->km_atual, locale: 'pt_BR') }} km</td>
        </tr>
        <tr>
            <td><span class="suave">Entrada:</span> {{ $ordem->data_entrada->format('d/m/Y') }}</td>
            <td><span class="suave">Saída:</span> {{ $ordem->data_saida?->format('d/m/Y') ?? '—' }}</td>
        </tr>
        <tr>
            <td>
                <span class="suave">Mecânico responsável:</span>
                {{ $ordem->mecanico->user->name }} ({{ $ordem->mecanico->especialidade->nome }})
            </td>
            <td>
                @if ($ordem->apoio->isNotEmpty())
                    <span class="suave">Apoio:</span>
                    {{ $ordem->apoio->map(fn ($m) => "{$m->user->name} ({$m->especialidade->nome})")->implode(', ') }}
                @endif
            </td>
        </tr>
    </table>

    @if ($ordem->observacoes)
        <h2>Relato do cliente</h2>
        <div class="relato">{{ $ordem->observacoes }}</div>
    @endif

    <h2>Serviços e peças</h2>
    <table class="itens">
        <thead>
            <tr>
                <th>Item</th>
                <th class="direita">Qtd.</th>
                <th class="direita">Preço</th>
                <th class="direita">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ordem->itens as $item)
                <tr>
                    <td>{{ $item->servico->nome }}</td>
                    <td class="direita">{{ $item->quantidade }}</td>
                    <td class="direita"><x-moeda :valor="$item->preco_unitario" /></td>
                    <td class="direita"><x-moeda :valor="$item->subtotal" /></td>
                </tr>
            @empty
                <tr><td colspan="4" class="suave">Nenhum item lançado.</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="3" class="direita">Total</td>
                <td class="direita"><x-moeda :valor="$ordem->total" /></td>
            </tr>
        </tbody>
    </table>

    {{-- O histórico e as anotações internas NÃO entram: este papel vai para o cliente. --}}

    <table class="assinaturas">
        <tr>
            <td><div class="linha">{{ config('oficina.nome') }}</div></td>
            <td><div class="linha">{{ $ordem->cliente->user->name }}</div></td>
        </tr>
    </table>
</body>
</html>
