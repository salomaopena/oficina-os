@props(['titulo', 'subtitulo' => null])
<!DOCTYPE html>
<html lang="pt-BR">
<x-cabeca :titulo="$titulo" />
<body class="bg-body-tertiary">
    <div class="d-flex min-vh-100">
        @include('partials.sidebar')

        <div class="d-flex flex-column flex-grow-1 min-w-0">
            @include('partials.topbar')

            <main class="container-fluid flex-grow-1 p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                    <div>
                        <h1 class="h3 mb-0">{{ $titulo }}</h1>
                        @if ($subtitulo)
                            <p class="text-body-secondary mb-0 mt-1">{{ $subtitulo }}</p>
                        @endif
                    </div>

                    @isset($acoes)
                        <div class="d-flex flex-wrap gap-2">{{ $acoes }}</div>
                    @endisset
                </div>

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
