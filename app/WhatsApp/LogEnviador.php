<?php

namespace App\WhatsApp;

use App\Support\Telefone;
use Illuminate\Support\Facades\Log;

/** O padrão em desenvolvimento: nada sai de verdade, a mensagem vai para o log. */
class LogEnviador implements Enviador
{
    public function enviar(string $para, string $mensagem): void
    {
        Log::info('WhatsApp (simulado) para '.Telefone::mascarar($para).': '.$mensagem);
    }
}
