<?php

namespace App\Enums;

enum StatusOs: string
{
    case Pendente = 'pendente';
    case EmAndamento = 'em_andamento';
    case Concluida = 'concluida';
    case Cancelada = 'cancelada';

    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::EmAndamento => 'Em andamento',
            self::Concluida => 'Concluída',
            self::Cancelada => 'Cancelada',
        };
    }

    public function cor(): string
    {
        return match ($this) {
            self::Pendente => 'text-bg-warning',
            self::EmAndamento => 'text-bg-primary',
            self::Concluida => 'text-bg-success',
            self::Cancelada => 'text-bg-danger',
        };
    }
}
