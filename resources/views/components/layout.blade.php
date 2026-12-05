@props(['titulo'])
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} - {{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="bg-light">
    @include('partials.menu')

    <main class="container py-4">
        <h1 class="h3 mb-4">{{ $titulo }}</h1>

        {{ $slot }}
    </main>

    <footer class="container text-body-secondary border-top py-3">
        <small>{{ config('app.name') }} &copy; {{ date('Y') }}</small>
    </footer>
</body>
</html>
