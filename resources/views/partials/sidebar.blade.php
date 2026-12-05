<aside class="offcanvas-lg offcanvas-start sidebar text-bg-primary" tabindex="-1" id="sidebar"
       aria-labelledby="sidebar-titulo" data-bs-theme="dark">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="sidebar-titulo">Menu</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar"
                aria-label="Fechar"></button>
    </div>

    <div class="offcanvas-body flex-column p-3">
        <a href="{{ route('dashboard') }}" class="fs-5 fw-bold text-white text-decoration-none mb-3 d-none d-lg-block">
            <i class="fa-solid fa-screwdriver-wrench text-warning me-2"></i>{{ config('app.name') }}
        </a>

        <ul class="nav nav-pills flex-column gap-1">
            @foreach (config('menu') as $item)
                <li class="nav-item">
                    <a href="{{ route($item['rota']) }}"
                       @class(['nav-link text-white', 'active bg-warning text-dark' => request()->routeIs($item['ativo'])])>
                        <i class="fa-solid {{ $item['icone'] }} fa-fw me-2"></i>{{ $item['rotulo'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</aside>
