@use('Illuminate\Support\Number')

<x-layout titulo="Dashboard">
    <ul>
        <li>Ordens de serviço: {{ $totalOrdens }}</li>
        <li>Pendentes: {{ $pendentes }}</li>
        <li>Em andamento: {{ $emAndamento }}</li>
        <li>Faturamento: {{ Number::currency($faturamento, in: 'BRL', locale: 'pt_BR') }}</li>
    </ul>
</x-layout>
