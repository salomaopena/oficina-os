<?php

namespace Database\Seeders;

use App\Enums\CodigoPerfil;
use App\Models\Perfil;
use Illuminate\Database\Seeder;

class PerfilSeeder extends Seeder
{
    public function run(): void
    {
        foreach (CodigoPerfil::cases() as $perfil) {
            Perfil::updateOrCreate(['codigo' => $perfil->value], ['nome' => $perfil->nome()]);
        }
    }
}
