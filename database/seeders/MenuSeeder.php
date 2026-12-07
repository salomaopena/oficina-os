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

        // grupo, nome, ícone, rota, padrão que marca como ativo, perfis, privilégio (opcional)
        $itens = [
            ['Oficina', 'Dashboard', 'fa-gauge-high', 'dashboard', 'dashboard', $todos],
            ['Oficina', 'Quadro', 'fa-table-columns', 'quadro', 'quadro', [...$equipe, CodigoPerfil::Mecanico]],
            ['Oficina', 'Agenda', 'fa-calendar-days', 'agenda.index', 'agenda.*', [...$equipe, CodigoPerfil::Mecanico], 'agenda.ver'],
            ['Oficina', 'Ordens de serviço', 'fa-clipboard-list', 'ordens.index', 'ordens.*', $todos],
            ['Cadastros', 'Clientes', 'fa-address-book', 'clientes.index', 'clientes.*', $equipe, 'clientes.ver'],
            ['Cadastros', 'Veículos', 'fa-car', 'veiculos.index', 'veiculos.*', [...$equipe, CodigoPerfil::Cliente], 'veiculos.ver'],
            ['Cadastros', 'Marcas', 'fa-tags', 'marcas.index', 'marcas.*', $equipe, 'marcas.gerir'],
            ['Cadastros', 'Modelos', 'fa-car-side', 'modelos.index', 'modelos.*', $equipe, 'modelos.gerir'],
            ['Cadastros', 'Serviços e peças', 'fa-boxes-stacked', 'servicos.index', 'servicos.*', $admin, 'servicos.gerir'],
            ['Cadastros', 'Estoque', 'fa-warehouse', 'estoque.index', 'estoque.*', $admin, 'estoque.gerir'],
            ['Cadastros', 'Mecânicos', 'fa-user-gear', 'mecanicos.index', 'mecanicos.*', $admin, 'mecanicos.gerir'],
            ['Administração', 'Contas a receber', 'fa-hand-holding-dollar', 'receber', 'receber', $admin, 'receber.ver'],
            ['Administração', 'Relatórios', 'fa-chart-column', 'relatorios.index', 'relatorios.*', $admin, 'relatorios.ver'],
            ['Administração', 'Avaliações', 'fa-star', 'avaliacoes.index', 'avaliacoes.*', $admin, 'avaliacoes.ver'],
            ['Administração', 'Usuários', 'fa-users-gear', 'usuarios.index', 'usuarios.*', $admin],
            ['Administração', 'Auditoria', 'fa-shield-halved', 'auditoria.index', 'auditoria.*', $admin, 'auditoria.ver'],
            ['Administração', 'Lixeira', 'fa-trash-can', 'lixeira.index', 'lixeira.*', $admin, 'lixeira.gerir'],
            ['Ajuda', 'Sobre', 'fa-circle-info', 'sobre', 'sobre', $todos],
        ];

        foreach ($itens as $posicao => $item) {
            [$grupo, $nome, $icone, $rota, $padrao, $perfis, $permissao] = array_pad($item, 7, null);

            $menu = Menu::updateOrCreate(['rota' => $rota], [
                'grupo' => $grupo,
                'nome' => $nome,
                'icone' => $icone,
                'padrao_ativo' => $padrao,
                'permissao' => $permissao,
                'ordem' => ($posicao + 1) * 10,
            ]);

            $menu->perfis()->sync(
                Perfil::whereIn('codigo', array_column($perfis, 'value'))->pluck('id')
            );
        }
    }
}
