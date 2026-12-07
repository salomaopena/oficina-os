<?php

namespace App\Console\Commands;

use App\Agenda\Lembretes;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('oficina:lembretes {--simular : só conta quem receberia, sem enviar nem marcar como enviado}')]
#[Description('Envia os lembretes de horário marcado e de revisão')]
class EnviarLembretes extends Command
{
    public function handle(Lembretes $lembretes): int
    {
        $simular = (bool) $this->option('simular');

        $horarios = $lembretes->dosHorarios($simular);
        $revisoes = $lembretes->deRevisao($simular);

        $verbo = $simular ? 'receberiam' : 'enviados';
        $this->components->info("Lembretes de horário {$verbo}: {$horarios}");
        $this->components->info("Lembretes de revisão {$verbo}: {$revisoes}");

        return self::SUCCESS;
    }
}
