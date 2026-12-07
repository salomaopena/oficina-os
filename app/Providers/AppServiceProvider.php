<?php

namespace App\Providers;

use App\Backup\BancoDeConferencia;
use App\Backup\BancoDeConferenciaMariaDb;
use App\Enums\Permissao;
use App\Models\Menu;
use App\Models\User;
use App\WhatsApp\Enviador;
use App\WhatsApp\HttpEnviador;
use App\WhatsApp\LogEnviador;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Onde a cópia é restaurada na conferência (nos testes, trocado por um de brincadeira).
        $this->app->bind(BancoDeConferencia::class, BancoDeConferenciaMariaDb::class);

        // Quem leva a mensagem ao WhatsApp é escolhido no .env (log ou http).
        $this->app->bind(Enviador::class, fn () => match (config('oficina.whatsapp.driver')) {
            'http' => new HttpEnviador((string) config('oficina.whatsapp.url'), (string) config('oficina.whatsapp.token')),
            default => new LogEnviador,
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Em desenvolvimento, avisa quando uma tela faz consultas escondidas (N+1).
        Model::preventLazyLoading(! $this->app->isProduction());

        // Se o endereço do sistema é https, todo link e formulário gerado também é.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceHttps();
        }

        // Os links de paginação saem com o visual do Bootstrap (o padrão é Tailwind).
        Paginator::useBootstrapFive();

        // Gate: uma permissão que não pertence a um model específico.
        Gate::define('ver-faturamento', fn (User $user) => $user->pode(Permissao::RelatoriosVer));

        // Sempre que o menu lateral for desenhado, ele recebe os itens do usuário.
        View::composer('partials.sidebar', function ($view) {
            $view->with('menus', Menu::visivelPara(auth()->user())->get()->filter->liberadoPara(auth()->user()));
        });
    }
}
