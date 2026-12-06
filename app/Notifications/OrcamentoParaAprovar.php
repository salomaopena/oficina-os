<?php

namespace App\Notifications;

use App\Models\Orcamento;
use App\Notifications\Canais\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

/** "Veja o orçamento e responda sem entrar no sistema." */
class OrcamentoParaAprovar extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public Orcamento $orcamento)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $notifiable->numeroWhatsApp() ? ['mail', WhatsAppChannel::class] : ['mail'];
    }

    public function toWhatsApp(object $notifiable): string
    {
        $this->orcamento->loadMissing('ordemServico.veiculo.modelo.marca');
        $veiculo = $this->orcamento->ordemServico->veiculo;
        $total = Number::currency((float) $this->orcamento->total, in: 'BRL', locale: 'pt_BR');

        return "Olá, {$notifiable->primeiro_nome}! O orçamento do seu {$veiculo->descricao} ficou em {$total}. "
            .'Veja e responda (sem senha, vale até '.$this->orcamento->expira_em->format('d/m/Y').'): '.$this->orcamento->link();
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Carrega de propósito o que a mensagem usa (a fila lê tudo de novo do banco).
        $this->orcamento->loadMissing('ordemServico.veiculo.modelo.marca');
        $ordem = $this->orcamento->ordemServico;
        $veiculo = $ordem->veiculo;
        $total = Number::currency((float) $this->orcamento->total, in: 'BRL', locale: 'pt_BR');

        return (new MailMessage)
            ->subject("Orçamento para o seu {$veiculo->descricao}")
            ->greeting("Olá, {$notifiable->name}!")
            ->line("Preparamos o orçamento do {$veiculo->descricao}, placa {$veiculo->placa}: {$total}.")
            ->line('Veja os itens e responda pelo botão abaixo. Não precisa de senha.')
            ->action('Ver e responder o orçamento', $this->orcamento->link())
            ->line('O link vale até '.$this->orcamento->expira_em->format('d/m/Y').' e é só seu: não o encaminhe.')
            ->line('Qualquer dúvida, ligue para '.config('oficina.telefone').'.')
            ->salutation(config('oficina.nome'));
    }
}
