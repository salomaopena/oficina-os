<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/** A lista de "antes de ligar" virou um comando: roda no servidor e diz o que falta. */
#[Signature('oficina:verificar {--demo : este é o servidor de demonstração}')]
#[Description('Confere se a instalação está pronta para produção')]
class VerificarProducao extends Command
{
    public function handle(): int
    {
        $falhas = 0;

        foreach ($this->checagens() as [$pergunta, $ok, $conserto]) {
            if ($ok) {
                $this->components->twoColumnDetail($pergunta, '<fg=green>OK</>');

                continue;
            }

            $falhas++;
            $this->components->twoColumnDetail($pergunta, '<fg=red>FALHOU</>');
            $this->line("    → {$conserto}");
        }

        $falhas
            ? $this->components->error("{$falhas} item(ns) para corrigir antes de ligar.")
            : $this->components->info('Tudo certo para produção.');

        return $falhas ? self::FAILURE : self::SUCCESS;
    }

    /** No primeiro deploy as tabelas ainda não existem (a migração vem depois): sem tabela, sem contas. */
    private function temContasDeTeste(): bool
    {
        return Schema::hasTable('users') && User::where('email', 'like', '%@oficina.test')->exists();
    }

    /** @return list<array{string, bool, string}> pergunta, resposta, o que fazer se falhar */
    private function checagens(): array
    {
        return [
            ['Ambiente é production', app()->isProduction(), 'APP_ENV=production no .env'],
            ['Modo de depuração desligado', ! config('app.debug'), 'APP_DEBUG=false: com ele ligado, um erro mostra senhas e caminhos'],
            ['Chave da aplicação definida', filled(config('app.key')), 'php artisan key:generate'],
            ['Endereço usa HTTPS', str_starts_with((string) config('app.url'), 'https://'), 'APP_URL=https://seu-dominio'],
            ['Cookie de sessão só por HTTPS', (bool) config('session.secure'), 'SESSION_SECURE_COOKIE=true'],
            ['E-mail sai de verdade', ! in_array(config('mail.default'), ['log', 'array'], true), 'MAIL_MAILER=smtp e os dados do provedor'],
            ['Fila não é síncrona', config('queue.default') !== 'sync', 'QUEUE_CONNECTION=database'],
            ['Nenhuma conta de demonstração', $this->option('demo') || ! $this->temContasDeTeste(), 'Apague os usuários @oficina.test e use php artisan oficina:criar-admin'],
            ['Modo demonstração só onde deve', config('oficina.demo') === (bool) $this->option('demo'), 'OFICINA_DEMO=true apaga o banco toda madrugada: só no servidor de demonstração (e verifique com --demo)'],
            ['Dados da oficina preenchidos', config('oficina.documento') !== '00.000.000/0001-00', 'OFICINA_CNPJ e demais OFICINA_* no .env'],
            ['Link das fotos criado', is_link(public_path('storage')) || is_dir(public_path('storage')), 'php artisan storage:link'],
        ];
    }
}
