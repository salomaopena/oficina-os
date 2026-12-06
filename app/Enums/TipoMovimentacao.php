<?php

namespace App\Enums;

enum TipoMovimentacao: string
{
    case SaldoInicial = 'saldo_inicial';
    case Entrada = 'entrada';
    case Saida = 'saida';
    case Devolucao = 'devolucao';
    case Ajuste = 'ajuste';

    public function rotulo(): string
    {
        return match ($this) {
            self::SaldoInicial => 'Saldo inicial',
            self::Entrada => 'Entrada (compra)',
            self::Saida => 'Uso em ordem',
            self::Devolucao => 'Devolução de ordem',
            self::Ajuste => 'Ajuste de contagem',
        };
    }

    /** O nome da cor no Bootstrap: o que entra é verde, o que sai é vermelho. */
    public function cor(): string
    {
        return match ($this) {
            self::SaldoInicial, self::Entrada, self::Devolucao => 'success',
            self::Saida => 'danger',
            self::Ajuste => 'warning',
        };
    }
}
