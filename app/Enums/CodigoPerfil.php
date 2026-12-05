<?php

namespace App\Enums;

enum CodigoPerfil: string
{
    case Admin = 'ADMIN';
    case Atendente = 'ATENDENTE';
    case Mecanico = 'MECANICO';
    case Cliente = 'CLIENTE';

    public function nome(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Atendente => 'Atendente',
            self::Mecanico => 'Mecânico',
            self::Cliente => 'Cliente',
        };
    }
}
