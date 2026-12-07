<?php

namespace App\Console\Commands;

use App\Backup\Aviso;
use App\Backup\Conferidor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('oficina:backup-conferir {arquivo? : a cópia a conferir (padrão: a mais recente)}')]
#[Description('Restaura a cópia num banco descartável e confere se veio tudo')]
class ConferirBackup extends Command
{
    public function handle(Conferidor $conferidor): int
    {
        $copia = $this->argument('arquivo') ?? $this->maisRecente();

        if ($copia === null) {
            Aviso::falha('conferir a cópia', 'Não há nenhuma cópia em '.storage_path('backups').'.');
            $this->components->error('Não há nenhuma cópia para conferir.');

            return self::FAILURE;
        }

        $problemas = $conferidor->conferir($copia);

        if ($problemas !== []) {
            foreach ($problemas as $problema) {
                $this->components->error($problema);
            }

            Aviso::falha('conferir a cópia '.basename($copia), implode(' ', $problemas));

            return self::FAILURE;
        }

        $this->components->info('Cópia conferida: '.basename($copia).' restaurou por inteiro e as contagens batem.');

        return self::SUCCESS;
    }

    private function maisRecente(): ?string
    {
        $copias = File::glob(storage_path('backups').'/oficina-*.sql.gz');
        sort($copias);

        return $copias === [] ? null : end($copias);
    }
}
