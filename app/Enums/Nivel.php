<?php

namespace App\Enums;

enum Nivel: string
{
    case Junior = 'junior';
    case Pleno = 'pleno';
    case Senior = 'senior';

    public function rotulo(): string
    {
        return match ($this) {
            self::Junior => 'Júnior',
            self::Pleno => 'Pleno',
            self::Senior => 'Sênior',
        };
    }

    public static function opcoes(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(fn (self $nivel) => $nivel->rotulo(), self::cases())
        );
    }
}
