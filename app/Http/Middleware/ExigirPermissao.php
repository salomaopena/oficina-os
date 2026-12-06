<?php

namespace App\Http\Middleware;

use App\Enums\Permissao;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExigirPermissao
{
    /**
     * Uso na rota: ->middleware('permissao:clientes.ver,clientes.criar')
     * Basta ter UM dos privilégios listados.
     */
    public function handle(Request $request, Closure $next, string ...$codigos): Response
    {
        $permissoes = array_map(Permissao::from(...), $codigos);

        abort_unless($request->user()?->pode(...$permissoes), 403);

        return $next($request);
    }
}
