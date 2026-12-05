<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Dashboard - {{ config('app.name') }}</title>
</head>
<body>
    <h1>Dashboard</h1>
    <ul>
        <li>Ordens de serviço: {{ $totalOrdens }}</li>
        <li>Pendentes: {{ $pendentes }}</li>
        <li>Em andamento: {{ $emAndamento }}</li>
        <li>Faturamento: R$ {{ number_format($faturamento, 2, ',', '.') }}</li>
    </ul>
    <a href="{{ route('ordens.index') }}">Ver ordens de serviço</a>
</body>
</html>
