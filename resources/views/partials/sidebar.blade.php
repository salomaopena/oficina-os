<aside class="offcanvas-lg offcanvas-start sidebar" tabindex="-1" id="sidebar"
       aria-labelledby="sidebar-titulo" data-bs-theme="dark">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="sidebar-titulo">{{ config('app.name') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar"
                aria-label="Fechar"></button>
    </div>

    <div class="offcanvas-body flex-column p-3">
        <a href="{{ route('dashboard') }}" class="sidebar-marca d-none d-lg-flex">
            <span class="logo"><i class="fa-solid fa-screwdriver-wrench"></i></span>
            {{ config('app.name') }}
        </a>

        <nav aria-label="Menu principal">
            {{-- Os itens já vêm ordenados; aqui só juntamos por seção. --}}
            @foreach ($menus->groupBy('grupo') as $grupo => $itens)
                @if ($grupo)
                    <div class="sidebar-grupo">{{ $grupo }}</div>
                @endif

                <ul class="nav flex-column gap-1">
                    @foreach ($itens as $menu)
                        @php($ativo = request()->routeIs($menu->padrao_ativo))
                        <li class="nav-item">
                            <a href="{{ route($menu->rota) }}" @class(['nav-link sidebar-link', 'active' => $ativo])
                               @if ($ativo) aria-current="page" @endif>
                                <i class="fa-solid {{ $menu->icone }} fa-fw"></i>{{ $menu->nome }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>
    </div>
</aside>
