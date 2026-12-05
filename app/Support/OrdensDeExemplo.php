<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Dados falsos e temporários.
 * No módulo 3 esta classe é apagada e os dados passam a vir do banco.
 */
class OrdensDeExemplo
{
    public static function todas(): Collection
    {
        return collect([
            [
                'numero' => 1001,
                'cliente' => 'Carlos Andrade',
                'veiculo' => 'Fiat Uno',
                'placa' => 'ABC1D23',
                'mecanico' => 'João Pereira',
                'status' => 'pendente',
                'total' => 400.00,
            ],
            [
                'numero' => 1002,
                'cliente' => 'Fernanda Lima',
                'veiculo' => 'Volkswagen Gol',
                'placa' => 'DEF4G56',
                'mecanico' => 'Adriana Souza',
                'status' => 'em_andamento',
                'total' => 1300.00,
            ],
            [
                'numero' => 1003,
                'cliente' => 'Roberto Nunes',
                'veiculo' => 'Honda CG 160',
                'placa' => 'HIJ7K89',
                'mecanico' => 'João Pereira',
                'status' => 'concluido',
                'total' => 550.00,
            ],
        ]);
    }

    public static function encontrar(int $numero): ?array
    {
        return self::todas()->firstWhere('numero', $numero);
    }
}
