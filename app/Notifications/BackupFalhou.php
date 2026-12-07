<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "O backup não está funcionando." Sem ShouldQueue de propósito: um aviso de falha
 * não pode depender da fila, que talvez seja justamente o que quebrou.
 */
class BackupFalhou extends Notification
{
    public function __construct(public string $etapa, public string $motivo) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Atenção: o backup do sistema falhou')
            ->greeting("Olá, {$notifiable->primeiro_nome}!")
            ->line("Etapa: {$this->etapa}.")
            ->line("O que aconteceu: {$this->motivo}")
            ->line('Enquanto isto não for resolvido, o sistema pode estar sem uma cópia recente e confiável. Veja o log do servidor.');
    }
}
