<?php

namespace App\Notifications;

use App\Models\Agendamento;
use App\Notifications\Canais\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "Você tem horário marcado": o aviso que evita o carro que não aparece. */
class LembreteDeHorario extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public Agendamento $agendamento)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $notifiable->numeroWhatsApp() ? ['mail', WhatsAppChannel::class] : ['mail'];
    }

    /** A data por extenso, não "amanhã": a fila pode atrasar e "amanhã" viraria "hoje" sem avisar. */
    private function quando(): string
    {
        return $this->agendamento->inicio->translatedFormat('l, d/m \à\s H:i');
    }

    private function carro(): string
    {
        $this->agendamento->loadMissing('veiculo.modelo.marca');

        return "{$this->agendamento->veiculo->descricao}, placa {$this->agendamento->veiculo->placa}";
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Seu horário na oficina: '.$this->agendamento->inicio->format('d/m \à\s H:i'))
            ->greeting("Olá, {$notifiable->primeiro_nome}!")
            ->line("Lembrando do seu horário: {$this->quando()}.")
            ->line("Veículo: {$this->carro()}.")
            ->line("Motivo: {$this->agendamento->motivo}.")
            ->line('Se não puder vir, ligue para '.config('oficina.telefone').' e liberamos o horário para outro cliente.')
            ->salutation(config('oficina.nome'));
    }

    public function toWhatsApp(object $notifiable): string
    {
        return "Olá, {$notifiable->primeiro_nome}! Lembrando do seu horário na oficina: {$this->quando()} ({$this->carro()}). "
            .'Não vai poder? Ligue '.config('oficina.telefone').'. '.config('oficina.nome');
    }
}
