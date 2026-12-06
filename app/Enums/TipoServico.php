<?php

namespace App\Enums;

enum TipoServico: string
{
    case Servico = 'servico';
    case Peca = 'peca';

    public function rotulo(): string
    {
        return match ($this) {
            self::Servico => 'Serviço',
            self::Peca => 'Peça',
        };
    }

    /** ['servico' => 'Serviço', 'peca' => 'Peça'], pronto para um <select>. */
    public static function opcoes(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(fn (self $tipo) => $tipo->rotulo(), self::cases())
        );
    }
}
