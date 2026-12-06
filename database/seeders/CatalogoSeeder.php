<?php

namespace Database\Seeders;

use App\Enums\TipoServico;
use App\Models\Especialidade;
use App\Models\Habilidade;
use App\Models\Marca;
use App\Models\Servico;
use Illuminate\Database\Seeder;

class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Mecatrônico', 'Eletricista', 'Funileiro'] as $nome) {
            Especialidade::create(['nome' => $nome]);
        }

        $habilidades = [
            'Alinhamento e balanceamento', 'Sistema de freios', 'Sistema de suspensão',
            'Sistema de direção', 'Sistema de transmissão', 'Injeção eletrônica',
            'Ar-condicionado automotivo', 'Sistema de arrefecimento', 'Troca de amortecedores',
            'Montagem e desmontagem de moto', 'Câmbio manual', 'Câmbio automático',
        ];

        foreach ($habilidades as $nome) {
            Habilidade::create(['nome' => $nome]);
        }

        $marcas = [
            'Fiat' => ['Uno', 'Argo', 'Strada'],
            'Volkswagen' => ['Gol', 'Polo', 'Saveiro'],
            'Chevrolet' => ['Onix', 'S10'],
            'Honda' => ['Civic', 'CG 160'],
            'Toyota' => ['Corolla', 'Hilux'],
        ];

        foreach ($marcas as $marca => $modelos) {
            $registro = Marca::create(['nome' => $marca]);

            foreach ($modelos as $modelo) {
                $registro->modelos()->create(['nome' => $modelo]);
            }
        }

        // Marcas ainda sem modelos: dão volume para testar busca e paginação.
        foreach (['BYD', 'Citroën', 'Ford', 'Hyundai', 'Jeep', 'Kia', 'Mitsubishi', 'Nissan', 'Peugeot', 'Renault', 'Yamaha'] as $nome) {
            Marca::create(['nome' => $nome]);
        }

        $servicos = [
            ['Manutenção programada', 400, TipoServico::Servico, null],
            ['Reparo e troca de óleo', 500, TipoServico::Servico, null],
            ['Alinhamento e balanceamento', 180, TipoServico::Servico, null],
            ['Revisão do sistema de freios', 350, TipoServico::Servico, null],
            ['Pneu 175/70 R14', 420, TipoServico::Peca, 16],
            ['Filtro de óleo', 45, TipoServico::Peca, 30],
            ['Pastilha de freio (jogo)', 160, TipoServico::Peca, 12],
            ['Parafuso de roda', 12.50, TipoServico::Peca, 200],
        ];

        foreach ($servicos as [$nome, $preco, $tipo, $estoque]) {
            Servico::create(compact('nome', 'preco', 'tipo', 'estoque'));
        }
    }
}
