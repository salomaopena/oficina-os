@props(['codigo', 'titulo', 'icone'])
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $codigo }} - {{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="bg-light">
    <main class="d-flex flex-column justify-content-center align-items-center text-center min-vh-100 p-4">
        <i class="fa-solid {{ $icone }} display-1 text-warning mb-3"></i>
        <h1 class="display-5 fw-bold">{{ $codigo }}</h1>
        <h2 class="h4">{{ $titulo }}</h2>
        <p class="text-body-secondary">{{ $slot }}</p>
        <a href="{{ route('dashboard') }}" class="btn btn-primary">Voltar ao início</a>
    </main>
</body>
</html>
