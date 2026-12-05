<?php

namespace Database\Seeders;

use App\Enums\Nivel;
use App\Models\Especialidade;
use App\Models\Perfil;
use App\Models\User;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        // Contas fixas para testar o sistema. Senha de todas: password
        $admin = User::factory()->create(['name' => 'Administrador', 'email' => 'admin@oficina.test']);
        $this->atribuir($admin, 'ADMIN');

        $atendente = User::factory()->create(['name' => 'Carla Atendente', 'email' => 'atendente@oficina.test']);
        $this->atribuir($atendente, 'ATENDENTE');

        // O mecânico também é cliente da oficina: um usuário, dois perfis.
        $mecanico = User::factory()->create(['name' => 'João Mecânico', 'email' => 'mecanico@oficina.test']);
        $this->atribuir($mecanico, 'MECANICO', 'CLIENTE');
        $mecanico->mecanico()->create([
            'especialidade_id' => Especialidade::where('nome', 'Mecatrônico')->value('id'),
            'nivel' => Nivel::Senior,
            'hora_inicio' => '08:00',
            'hora_fim' => '18:00',
        ]);
        $mecanico->cliente()->create();

        $cliente = User::factory()->create(['name' => 'Maria Cliente', 'email' => 'cliente@oficina.test']);
        $this->atribuir($cliente, 'CLIENTE');
        $cliente->cliente()->create();
    }

    private function atribuir(User $user, string ...$codigos): void
    {
        $ids = Perfil::whereIn('codigo', $codigos)->pluck('id');

        $user->perfis()->attach($ids, ['inicio' => today()]);
    }
}
