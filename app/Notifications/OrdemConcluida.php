<?php

namespace App\Notifications;

use App\Models\OrdemServico;
use App\Notifications\Canais\WhatsAppChannel;
use App\Ordens\Avaliacoes;
use App\Ordens\PdfDaOrdem;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

/**
 * "Seu carro está pronto."
 * ShouldQueue: quem clicou em "Concluir" não espera o e-mail sair.
 */
class OrdemConcluida extends Notification implements ShouldQueue
{
    use Queueable;

    /** O servidor de e-mail falha às vezes: tenta de novo, com calma. */
    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public OrdemServico $ordem)
    {
        // Só entra na fila depois que a transação do banco for confirmada.
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        // O e-mail sempre. O WhatsApp só para quem aceitou e tem celular válido.
        return $notifiable->numeroWhatsApp() ? ['mail', WhatsAppChannel::class] : ['mail'];
    }

    public function toWhatsApp(object $notifiable): string
    {
        $veiculo = $this->ordem->veiculo;

        return "Olá, {$notifiable->primeiro_nome}! O seu {$veiculo->descricao} (placa {$veiculo->placa}) está pronto para retirar. "
            .'Conte como foi o atendimento (leva um minuto): '.app(Avaliacoes::class)->link($this->ordem).' '
            .config('oficina.nome').' · '.config('oficina.telefone');
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Gerar o PDF carrega o veículo, os itens e o resto de que precisamos.
        $pdf = PdfDaOrdem::gerar($this->ordem)->output();
        $veiculo = $this->ordem->veiculo;
        $total = Number::currency($this->ordem->total, in: 'BRL', locale: 'pt_BR');

        return (new MailMessage)
            ->subject("Seu {$veiculo->descricao} está pronto")
            ->greeting("Olá, {$notifiable->primeiro_nome}!")
            ->line("A ordem de serviço nº {$this->ordem->id} foi concluída. O {$veiculo->descricao}, placa {$veiculo->placa}, já pode ser retirado.")
            ->line("Total: {$total}")
            ->action('Ver a ordem', route('ordens.show', $this->ordem))
            ->line('Conte como foi o atendimento, leva um minuto: '.app(Avaliacoes::class)->link($this->ordem))
            ->line('Qualquer dúvida, ligue para '.config('oficina.telefone').'.')
            ->salutation(config('oficina.nome'))
            ->attachData($pdf, PdfDaOrdem::nomeDoArquivo($this->ordem), ['mime' => 'application/pdf']);
    }
}
