<header class="navbar bg-white border-bottom px-3">
    <button class="btn btn-outline-primary d-lg-none" type="button" data-bs-toggle="offcanvas"
            data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Abrir menu">
        <i class="fa-solid fa-bars"></i>
    </button>

    <div class="dropdown ms-auto">
        <button class="btn btn-link text-body-secondary text-decoration-none dropdown-toggle" type="button"
                data-bs-toggle="dropdown" aria-expanded="false">
            <x-avatar :usuario="auth()->user()" class="me-1 align-middle" /> {{ auth()->user()->name }}
        </button>

        <ul class="dropdown-menu dropdown-menu-end">
            <li>
                <a class="dropdown-item" href="{{ route('perfil.edit') }}">
                    <i class="fa-solid fa-id-card me-2"></i> Meu perfil
                </a>
            </li>
            <li>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="dropdown-item">
                        <i class="fa-solid fa-right-from-bracket me-2"></i> Sair
                    </button>
                </form>
            </li>
        </ul>
    </div>
</header>
