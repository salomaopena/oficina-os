<?php

namespace App\Notifications;

use App\Models\Veiculo;
use App\Notifications\Canais\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "Faz tempo que o seu carro não passa por aqui." Só chega a quem pediu esse tipo de aviso. */
class LembreteDeRevisao extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    /** @param  int  $meses  há quantos meses foi a última visita (calculado na hora de escolher, não na hora de enviar) */
    public function __construct(public Veiculo $veiculo, public int $meses)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $notifiable->numeroWhatsApp() ? ['mail', WhatsAppChannel::class] : ['mail'];
    }

    private function carro(): string
    {
        $this->veiculo->loadMissing('modelo.marca');

        return "{$this->veiculo->descricao} (placa {$this->veiculo->placa})";
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Hora de uma revisão no seu {$this->veiculo->descricao}?")
            ->greeting("Olá, {$notifiable->primeiro_nome}!")
            ->line("Faz {$this->meses} meses que o {$this->carro()} passou por aqui. Uma revisão em dia evita problemas maiores.")
            ->line('Para marcar um horário, ligue para '.config('oficina.telefone').'.')
            ->line('Você recebe este aviso porque pediu lembretes de revisão em Meu perfil. Para parar, desmarque a opção lá.')
            ->action('Abrir Meu perfil', route('perfil.edit'))
            ->salutation(config('oficina.nome'));
    }

    public function toWhatsApp(object $notifiable): string
    {
        return "Olá, {$notifiable->primeiro_nome}! Faz {$this->meses} meses que o {$this->carro()} passou pela oficina. "
            .'Que tal uma revisão? Ligue '.config('oficina.telefone').'. Para parar de receber, desmarque em Meu perfil. '.config('oficina.nome');
    }
}
