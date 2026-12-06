<?php

namespace App\WhatsApp;

/**
 * Quem leva a mensagem até o WhatsApp. O resto do sistema só conhece esta porta:
 * trocar de provedor (ou de "log" para o de verdade) é trocar uma linha do .env.
 */
interface Enviador
{
    /** @param  string  $para  número já no formato internacional, só dígitos (5511987654321) */
    public function enviar(string $para, string $mensagem): void;
}
