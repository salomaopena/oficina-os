@props(['titulo'])
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} - {{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="bg-primary">
    <main class="container d-flex justify-content-center align-items-center min-vh-100 py-4">
        <div class="card border-0 shadow-lg w-100 cartao-visitante">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <i class="fa-solid fa-screwdriver-wrench fa-3x text-warning mb-2"></i>
                    <h1 class="h4 mb-1">{{ config('app.name') }}</h1>
                    <p class="text-body-secondary mb-0">{{ $titulo }}</p>
                </div>

                <x-alertas />

                {{ $slot }}
            </div>
        </div>
    </main>
</body>
</html>
