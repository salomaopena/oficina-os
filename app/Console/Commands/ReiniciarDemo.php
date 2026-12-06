<?php

namespace App\Console\Commands;

use Database\Seeders\CatalogoSeeder;
use Database\Seeders\DemonstracaoSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PerfilSeeder;
use Database\Seeders\UsuarioSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Zera o servidor de demonstração, para cada apresentação começar do mesmo ponto. */
#[Signature('oficina:reiniciar-demo')]
#[Description('APAGA TUDO e recria os dados de demonstração (só com OFICINA_DEMO=true)')]
class ReiniciarDemo extends Command
{
    public function handle(): int
    {
        // Trava dupla: este comando apaga o banco inteiro. Só roda onde alguém ligou o modo demonstração.
        if (! config('oficina.demo')) {
            $this->components->error('Recusado: este servidor não está em modo demonstração (OFICINA_DEMO=true).');

            return self::FAILURE;
        }

        $this->call('migrate:fresh', ['--force' => true]);

        // Em produção o DatabaseSeeder pula as contas de teste. Aqui elas são justamente o objetivo.
        fake()->seed(2026);
        $this->call('db:seed', ['--class' => PerfilSeeder::class, '--force' => true]);
        $this->call('db:seed', ['--class' => MenuSeeder::class, '--force' => true]);
        $this->call('db:seed', ['--class' => CatalogoSeeder::class, '--force' => true]);
        $this->call('db:seed', ['--class' => UsuarioSeeder::class, '--force' => true]);
        $this->call('db:seed', ['--class' => DemonstracaoSeeder::class, '--force' => true]);

        $this->components->info('Demonstração recriada.');

        return self::SUCCESS;
    }
}
