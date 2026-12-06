<?php

namespace App\Providers;

use App\Enums\CodigoPerfil;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Em desenvolvimento, avisa quando uma tela faz consultas escondidas (N+1).
        Model::preventLazyLoading(! $this->app->isProduction());

        // Os links de paginação saem com o visual do Bootstrap (o padrão é Tailwind).
        Paginator::useBootstrapFive();

        // Gate: uma permissão que não pertence a um model específico.
        Gate::define('ver-faturamento', fn (User $user) => $user->temPerfil(CodigoPerfil::Admin));

        // Sempre que o menu lateral for desenhado, ele recebe os itens do usuário.
        View::composer('partials.sidebar', function ($view) {
            $view->with('menus', Menu::visivelPara(auth()->user())->get());
        });
    }
}
