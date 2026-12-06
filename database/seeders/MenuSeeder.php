<?php

namespace Database\Seeders;

use App\Enums\CodigoPerfil;
use App\Models\Menu;
use App\Models\Perfil;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $todos = CodigoPerfil::cases();
        $admin = [CodigoPerfil::Admin];
        $equipe = [CodigoPerfil::Admin, CodigoPerfil::Atendente];

        // nome, ícone, rota, padrão que marca como ativo, perfis
        $itens = [
            ['Dashboard', 'fa-gauge-high', 'dashboard', 'dashboard', $todos],
            ['Ordens de serviço', 'fa-clipboard-list', 'ordens.index', 'ordens.*', $todos],
            ['Clientes', 'fa-address-book', 'clientes.index', 'clientes.*', $equipe],
            ['Veículos', 'fa-car', 'veiculos.index', 'veiculos.*', [...$equipe, CodigoPerfil::Cliente]],
            ['Marcas', 'fa-tags', 'marcas.index', 'marcas.*', $equipe],
            ['Modelos', 'fa-car-side', 'modelos.index', 'modelos.*', $equipe],
            ['Serviços e peças', 'fa-boxes-stacked', 'servicos.index', 'servicos.*', $admin],
            ['Mecânicos', 'fa-user-gear', 'mecanicos.index', 'mecanicos.*', $admin],
            ['Usuários', 'fa-users-gear', 'usuarios.index', 'usuarios.*', $admin],
            ['Lixeira', 'fa-trash-can', 'lixeira.index', 'lixeira.*', $admin],
            ['Sobre', 'fa-circle-info', 'sobre', 'sobre', $todos],
        ];

        foreach ($itens as $posicao => [$nome, $icone, $rota, $padrao, $perfis]) {
            $menu = Menu::updateOrCreate(['rota' => $rota], [
                'nome' => $nome,
                'icone' => $icone,
                'padrao_ativo' => $padrao,
                'ordem' => ($posicao + 1) * 10,
            ]);

            $menu->perfis()->sync(
                Perfil::whereIn('codigo', array_column($perfis, 'value'))->pluck('id')
            );
        }
    }
}
