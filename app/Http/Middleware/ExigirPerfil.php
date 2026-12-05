<?php

namespace App\Http\Middleware;

use App\Enums\CodigoPerfil;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExigirPerfil
{
    /**
     * Uso na rota: ->middleware('perfil:ADMIN,ATENDENTE')
     * Basta ter UM dos perfis listados.
     */
    public function handle(Request $request, Closure $next, string ...$codigos): Response
    {
        $perfis = array_map(CodigoPerfil::from(...), $codigos);

        abort_unless($request->user()?->temPerfil(...$perfis), 403);

        return $next($request);
    }
}
