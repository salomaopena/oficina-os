<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>OS {{ $ordem['numero'] }} - {{ config('app.name') }}</title>
</head>
<body>
    <h1>OS {{ $ordem['numero'] }}</h1>
    <p>Cliente: {{ $ordem['cliente'] }}</p>
    <p>Veículo: {{ $ordem['veiculo'] }} - {{ $ordem['placa'] }}</p>
    <p>Mecânico: {{ $ordem['mecanico'] }}</p>
    <p>Total: R$ {{ number_format($ordem['total'], 2, ',', '.') }}</p>
    <a href="{{ route('ordens.index') }}">Voltar à lista</a>
</body>
</html>
