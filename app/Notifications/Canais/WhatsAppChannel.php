<?php

namespace App\Notifications\Canais;

use App\WhatsApp\Enviador;
use Illuminate\Notifications\Notification;
use Throwable;

/**
 * Um canal de notificação, como o "mail", mas para WhatsApp.
 * A notificação só diz O QUE escrever (toWhatsApp); aqui se decide SE e COMO enviar.
 */
class WhatsAppChannel
{
    public function __construct(private Enviador $enviador) {}

    public function send(object $notifiable, Notification $notification): void
    {
        // Conferido de novo na hora de enviar: a pessoa pode ter desligado enquanto a mensagem esperava na fila.
        $numero = $notifiable->numeroWhatsApp();

        if ($numero === null) {
            return;
        }

        try {
            $this->enviador->enviar($numero, $notification->toWhatsApp($notifiable));
        } catch (Throwable $erro) {
            // O WhatsApp é um bônus: se ele cair, o e-mail (que já saiu) não pode ser refeito nem a fila falhar.
            report($erro);
        }
    }
}
