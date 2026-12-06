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

        // grupo, nome, ícone, rota, padrão que marca como ativo, perfis
        $itens = [
            ['Oficina', 'Dashboard', 'fa-gauge-high', 'dashboard', 'dashboard', $todos],
            ['Oficina', 'Quadro', 'fa-table-columns', 'quadro', 'quadro', [...$equipe, CodigoPerfil::Mecanico]],
            ['Oficina', 'Ordens de serviço', 'fa-clipboard-list', 'ordens.index', 'ordens.*', $todos],
            ['Cadastros', 'Clientes', 'fa-address-book', 'clientes.index', 'clientes.*', $equipe],
            ['Cadastros', 'Veículos', 'fa-car', 'veiculos.index', 'veiculos.*', [...$equipe, CodigoPerfil::Cliente]],
            ['Cadastros', 'Marcas', 'fa-tags', 'marcas.index', 'marcas.*', $equipe],
            ['Cadastros', 'Modelos', 'fa-car-side', 'modelos.index', 'modelos.*', $equipe],
            ['Cadastros', 'Serviços e peças', 'fa-boxes-stacked', 'servicos.index', 'servicos.*', $admin],
            ['Cadastros', 'Estoque', 'fa-warehouse', 'estoque.index', 'estoque.*', $admin],
            ['Cadastros', 'Mecânicos', 'fa-user-gear', 'mecanicos.index', 'mecanicos.*', $admin],
            ['Administração', 'Contas a receber', 'fa-hand-holding-dollar', 'receber', 'receber', $admin],
            ['Administração', 'Relatórios', 'fa-chart-column', 'relatorios.index', 'relatorios.*', $admin],
            ['Administração', 'Usuários', 'fa-users-gear', 'usuarios.index', 'usuarios.*', $admin],
            ['Administração', 'Lixeira', 'fa-trash-can', 'lixeira.index', 'lixeira.*', $admin],
            ['Ajuda', 'Sobre', 'fa-circle-info', 'sobre', 'sobre', $todos],
        ];

        foreach ($itens as $posicao => [$grupo, $nome, $icone, $rota, $padrao, $perfis]) {
            $menu = Menu::updateOrCreate(['rota' => $rota], [
                'grupo' => $grupo,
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
