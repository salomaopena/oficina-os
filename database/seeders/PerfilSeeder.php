<?php

namespace Database\Seeders;

use App\Models\Perfil;
use Illuminate\Database\Seeder;

class PerfilSeeder extends Seeder
{
    public function run(): void
    {
        $perfis = [
            'ADMIN' => 'Administrador',
            'MECANICO' => 'Mecânico',
            'CLIENTE' => 'Cliente',
        ];

        foreach ($perfis as $codigo => $nome) {
            Perfil::updateOrCreate(['codigo' => $codigo], ['nome' => $nome]);
        }
    }
}
