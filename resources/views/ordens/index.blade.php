@use('Illuminate\Support\Number')

<x-layout titulo="Ordens de serviço">
    <table>
        <thead>
            <tr>
                <th>OS</th>
                <th>Cliente</th>
                <th>Veículo</th>
                <th>Status</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ordens as $ordem)
                <tr>
                    <td><a href="{{ route('ordens.show', $ordem['numero']) }}">{{ $ordem['numero'] }}</a></td>
                    <td>{{ $ordem['cliente'] }}</td>
                    <td>{{ $ordem['veiculo'] }}</td>
                    <td><x-status-os :status="$ordem['status']" /></td>
                    <td>{{ Number::currency($ordem['total'], in: 'BRL', locale: 'pt_BR') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">Nenhuma ordem de serviço cadastrada.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</x-layout>
