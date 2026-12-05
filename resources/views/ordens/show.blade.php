@use('Illuminate\Support\Number')

<x-layout :titulo="'OS ' . $ordem['numero']">
    <p>Cliente: {{ $ordem['cliente'] }}</p>
    <p>Veículo: {{ $ordem['veiculo'] }} - {{ $ordem['placa'] }}</p>
    <p>Mecânico: {{ $ordem['mecanico'] }}</p>
    <p>Status: <x-status-os :status="$ordem['status']" /></p>
    <p>Total: {{ Number::currency($ordem['total'], in: 'BRL', locale: 'pt_BR') }}</p>
    <a href="{{ route('ordens.index') }}">Voltar à lista</a>
</x-layout>
