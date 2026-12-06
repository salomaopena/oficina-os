<?php

namespace App\Console\Commands;

use App\Enums\CodigoPerfil;
use App\Models\Perfil;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/** Cria o primeiro administrador no servidor, sem deixar nenhuma senha conhecida no código. */
#[Signature('oficina:criar-admin')]
#[Description('Cria um administrador, perguntando nome, e-mail e senha')]
class CriarAdmin extends Command
{
    public function handle(): int
    {
        $nome = text('Nome', required: true);
        $email = text('E-mail', required: true, validate: fn (string $v) => $this->erro('email', $v));
        $senha = password('Senha (mínimo 12 caracteres)', required: true, validate: fn (string $v) => $this->erro('senha', $v));

        $perfil = Perfil::where('codigo', CodigoPerfil::Admin->value)->first();

        if (! $perfil) {
            $this->components->error('Os perfis não existem. Rode "php artisan db:seed --force" antes.');

            return self::FAILURE;
        }

        // A senha é digitada aqui, nunca vai para um argumento (ficaria no histórico do terminal).
        $admin = User::create(['name' => $nome, 'email' => $email, 'password' => $senha]);
        $admin->perfis()->attach($perfil, ['inicio' => today()]);

        $this->components->info("Administrador {$email} criado.");

        return self::SUCCESS;
    }

    private function erro(string $campo, string $valor): ?string
    {
        $regras = $campo === 'email'
            ? ['email' => ['email', 'max:255', 'unique:users,email']]
            : ['senha' => ['min:12']];

        $validador = Validator::make([$campo => $valor], $regras, [], ['email' => 'e-mail', 'senha' => 'senha']);

        return $validador->fails() ? $validador->errors()->first() : null;
    }
}
