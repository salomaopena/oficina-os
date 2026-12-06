<?php

namespace App\WhatsApp;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Fala com um provedor de WhatsApp por HTTP. Cada provedor (Z-API, Twilio, a API oficial da Meta)
 * tem o seu formato: ESTA é a única classe que muda de um para o outro.
 * Aqui, o formato genérico mais comum: um POST em JSON com "to" e "message", com token.
 */
class HttpEnviador implements Enviador
{
    public function __construct(private string $url, private string $token) {}

    public function enviar(string $para, string $mensagem): void
    {
        if ($this->url === '') {
            throw new RuntimeException('Defina OFICINA_WHATSAPP_URL no .env para usar o envio por HTTP.');
        }

        Http::withToken($this->token)
            ->acceptJson()
            ->timeout(10)
            // Falha de rede é comum: duas tentativas rápidas. A fila ainda tenta de novo depois.
            ->retry(2, 300)
            ->post($this->url, ['to' => $para, 'message' => $mensagem])
            ->throw();
    }
}
