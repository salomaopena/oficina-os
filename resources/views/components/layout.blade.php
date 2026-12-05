@props(['titulo'])
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} - {{ config('app.name') }}</title>
</head>
<body>
    @include('partials.menu')

    <main>
        <h1>{{ $titulo }}</h1>

        {{ $slot }}
    </main>

    <footer>
        <small>{{ config('app.name') }} &copy; {{ date('Y') }}</small>
    </footer>
</body>
</html>
