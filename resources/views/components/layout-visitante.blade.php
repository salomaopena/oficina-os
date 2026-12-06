@props(['titulo'])
<!DOCTYPE html>
<html lang="pt-BR">
<x-cabeca :titulo="$titulo" />
<body>
    <div class="row g-0 min-vh-100">
        {{-- O lado da marca só aparece em telas grandes. --}}
        <aside class="col-lg-6 d-none d-lg-flex flex-column justify-content-between p-5 painel-marca" data-bs-theme="dark">
            <div class="d-flex align-items-center gap-3 fs-5 fw-bold">
                <span class="logo"><i class="fa-solid fa-screwdriver-wrench"></i></span>
                {{ config('app.name') }}
            </div>

            <div>
                <h2 class="display-6 fw-bold mb-4">A sua oficina,<br>do relato à entrega.</h2>
                <ul class="list-unstyled fs-5 text-white opacity-75">
                    <li class="mb-3"><i class="fa-solid fa-clipboard-list fa-fw text-warning me-3"></i>Ordens de serviço sem papel</li>
                    <li class="mb-3"><i class="fa-solid fa-boxes-stacked fa-fw text-warning me-3"></i>Estoque sempre certo</li>
                    <li><i class="fa-solid fa-car fa-fw text-warning me-3"></i>O cliente acompanha o carro</li>
                </ul>
            </div>

            <small class="text-white-50">{{ config('app.name') }} &copy; {{ date('Y') }}</small>
        </aside>

        <main class="col-lg-6 d-flex justify-content-center align-items-center p-4">
            <div class="w-100 cartao-visitante">
                <div class="mb-4">
                    <span class="logo mb-3 d-lg-none"><i class="fa-solid fa-screwdriver-wrench"></i></span>
                    <h1 class="h3 mb-1">{{ $titulo }}</h1>
                    <p class="text-body-secondary mb-0">{{ config('app.name') }}</p>
                </div>

                <x-alertas />

                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
