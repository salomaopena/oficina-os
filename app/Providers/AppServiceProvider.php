<?php

namespace App\Providers;

use App\Models\Menu;
use Illuminate\Database\Eloquent\Model;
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

        // Sempre que o menu lateral for desenhado, ele recebe os itens do usuário.
        View::composer('partials.sidebar', function ($view) {
            $view->with('menus', Menu::visivelPara(auth()->user())->get());
        });
    }
}
