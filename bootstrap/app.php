<?php

use App\Http\Middleware\CabecalhosDeSeguranca;
use App\Http\Middleware\ExigirPerfil;
use App\Http\Middleware\ExigirPermissao;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['perfil' => ExigirPerfil::class, 'permissao' => ExigirPermissao::class]);

        $middleware->web(append: [CabecalhosDeSeguranca::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Quem erra a senha atual não pode ter o que digitou devolvido na página (nem guardado na sessão).
        $exceptions->dontFlash(['senha_atual']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
