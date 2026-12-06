@props(['tipo', 'titulo', 'dados', 'moeda' => false])

{{-- O JavaScript desenha no canvas; a tabela mostra os mesmos números para quem não vê o desenho. --}}
<div class="card h-100">
    <div class="card-header">{{ $titulo }}</div>
    <div class="card-body">
        <div class="grafico">
            <canvas data-grafico="{{ $tipo }}" data-dados="{{ json_encode($dados->values()) }}"
                    role="img" aria-label="{{ $titulo }}. Os números estão na tabela abaixo."></canvas>
        </div>

        <details class="mt-3 small">
            <summary class="text-body-secondary">Ver os números</summary>
            <table class="table table-sm mb-0 mt-2">
                <tbody>
                    @foreach ($dados as $linha)
                        <tr>
                            <td>{{ $linha['rotulo'] }}</td>
                            <td class="text-end">
                                @if ($moeda)
                                    <x-moeda :valor="$linha['valor']" />
                                @else
                                    {{ $linha['valor'] }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </details>
    </div>
</div>
