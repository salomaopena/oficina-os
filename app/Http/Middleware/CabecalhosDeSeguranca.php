<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pede ao navegador que se proteja: sem adivinhar tipos, sem ser colocado dentro de outro site. */
class CabecalhosDeSeguranca
{
    public function handle(Request $request, Closure $next): Response
    {
        $resposta = $next($request);

        $resposta->headers->add([
            // O arquivo é o que o servidor diz que é: nada de "adivinhar" que uma imagem é um script.
            'X-Content-Type-Options' => 'nosniff',
            // Nenhum outro site pode mostrar o nosso dentro de um quadro (clickjacking).
            'X-Frame-Options' => 'SAMEORIGIN',
            // Ao sair para outro site, só o endereço do site vai junto, nunca o caminho completo.
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            // Nada de câmara, microfone ou localização.
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ]);

        // HSTS: "daqui em diante, só por HTTPS". Só faz sentido quando a conexão já é segura.
        if ($request->isSecure()) {
            $resposta->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $resposta;
    }
}
