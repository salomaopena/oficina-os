<?php

namespace App\Enums;

enum StatusDoAgendamento: string
{
    case Agendado = 'agendado';
    case Compareceu = 'compareceu';
    case Faltou = 'faltou';
    case Cancelado = 'cancelado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Agendado => 'Agendado',
            self::Compareceu => 'Compareceu',
            self::Faltou => 'Faltou',
            self::Cancelado => 'Cancelado',
        };
    }

    public function cor(): string
    {
        return match ($this) {
            self::Agendado => 'primary',
            self::Compareceu => 'success',
            self::Faltou => 'warning',
            self::Cancelado => 'secondary',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::Agendado => 'fa-calendar-check',
            self::Compareceu => 'fa-circle-check',
            self::Faltou => 'fa-user-slash',
            self::Cancelado => 'fa-ban',
        };
    }

    /** Só quem ainda vai chegar ocupa uma vaga: faltou, cancelou e já compareceu liberam o horário. */
    public function ocupaVaga(): bool
    {
        return $this === self::Agendado;
    }
}
