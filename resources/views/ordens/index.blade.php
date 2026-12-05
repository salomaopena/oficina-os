<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Ordens de serviço - {{ config('app.name') }}</title>
</head>
<body>
    <h1>Ordens de serviço</h1>
    <ul>
        @foreach ($ordens as $ordem)
            <li>
                <a href="{{ route('ordens.show', $ordem['numero']) }}">OS {{ $ordem['numero'] }}</a>
                - {{ $ordem['cliente'] }} ({{ $ordem['veiculo'] }})
            </li>
        @endforeach
    </ul>
    <a href="{{ route('dashboard') }}">Voltar ao dashboard</a>
</body>
</html>
