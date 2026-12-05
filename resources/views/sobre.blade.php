<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Sobre - {{ config('app.name') }}</title>
</head>
<body>
    <h1>{{ config('app.name') }}</h1>
    <p>Sistema de ordens de serviço para oficinas mecânicas.</p>
    <p>Hoje é {{ now()->translatedFormat('l, d/m/Y') }}.</p>
    <a href="{{ route('ordens.index') }}">Ver ordens de serviço</a>
</body>
</html>
