@props(['codigo', 'titulo', 'icone'])
<!DOCTYPE html>
<html lang="pt-BR">
<x-cabeca :titulo="$codigo" />
<body class="bg-body-tertiary">
    <main class="d-flex flex-column justify-content-center align-items-center text-center min-vh-100 p-4">
        <i class="fa-solid {{ $icone }} display-1 text-warning mb-3"></i>
        <h1 class="display-5 fw-bold">{{ $codigo }}</h1>
        <h2 class="h4">{{ $titulo }}</h2>
        <p class="text-body-secondary">{{ $slot }}</p>
        <a href="{{ route('dashboard') }}" class="btn btn-primary">Voltar ao início</a>
    </main>
</body>
</html>
