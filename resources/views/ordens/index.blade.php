@use('Illuminate\Support\Number')

<x-layout titulo="Ordens de serviço">
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>OS</th>
                        <th>Cliente</th>
                        <th>Veículo</th>
                        <th>Status</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ordens as $ordem)
                        <tr>
                            <td><a href="{{ route('ordens.show', $ordem['numero']) }}">{{ $ordem['numero'] }}</a></td>
                            <td>{{ $ordem['cliente'] }}</td>
                            <td>{{ $ordem['veiculo'] }}</td>
                            <td><x-status-os :status="$ordem['status']" /></td>
                            <td class="text-end">{{ Number::currency($ordem['total'], in: 'BRL', locale: 'pt_BR') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-body-secondary">Nenhuma ordem de serviço cadastrada.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layout>
