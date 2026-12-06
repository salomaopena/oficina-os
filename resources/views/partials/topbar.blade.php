<header class="navbar topbar sticky-top px-3 px-md-4">
    <button class="btn btn-icone d-lg-none" type="button" data-bs-toggle="offcanvas"
            data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Abrir menu">
        <i class="fa-solid fa-bars"></i>
    </button>

    <div class="d-flex align-items-center gap-1 ms-auto">
        <button type="button" class="btn btn-icone" data-alternar-tema
                title="Tema claro ou escuro" aria-label="Alternar entre tema claro e escuro">
            <i class="fa-solid fa-moon so-no-claro"></i>
            <i class="fa-solid fa-sun so-no-escuro"></i>
        </button>

        <div class="dropdown">
            <button class="btn btn-link text-body text-decoration-none dropdown-toggle fw-medium" type="button"
                    data-bs-toggle="dropdown" aria-expanded="false">
                <x-avatar :usuario="auth()->user()" class="me-1 align-middle" />
                <span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
            </button>

            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li>
                    <a class="dropdown-item" href="{{ route('perfil.edit') }}">
                        <i class="fa-solid fa-id-card fa-fw me-2"></i>Meu perfil
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item">
                            <i class="fa-solid fa-right-from-bracket fa-fw me-2"></i>Sair
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
