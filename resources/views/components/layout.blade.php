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
    <div class="d-flex min-vh-100">
        @include('partials.sidebar')

        <div class="d-flex flex-column flex-grow-1 min-w-0">
            @include('partials.topbar')

            <main class="container-fluid flex-grow-1 p-4">
                <h1 class="h3 mb-4">{{ $titulo }}</h1>

                <x-alertas />

                {{ $slot }}
            </main>

            <footer class="text-body-secondary border-top px-4 py-3">
                <small>{{ config('app.name') }} &copy; {{ date('Y') }}</small>
            </footer>
        </div>
    </div>
</body>
</html>
