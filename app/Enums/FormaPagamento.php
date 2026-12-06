<?php

namespace App\Enums;

enum FormaPagamento: string
{
    case Dinheiro = 'dinheiro';
    case Pix = 'pix';
    case CartaoDebito = 'cartao_debito';
    case CartaoCredito = 'cartao_credito';
    case Transferencia = 'transferencia';

    public function rotulo(): string
    {
        return match ($this) {
            self::Dinheiro => 'Dinheiro',
            self::Pix => 'Pix',
            self::CartaoDebito => 'Cartão de débito',
            self::CartaoCredito => 'Cartão de crédito',
            self::Transferencia => 'Transferência',
        };
    }

    /** ['pix' => 'Pix', ...], pronto para um <select>. */
    public static function opcoes(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(fn (self $forma) => $forma->rotulo(), self::cases())
        );
    }
}
