<?php

namespace App\Enums;

enum MomentoDaFoto: string
{
    case Entrada = 'entrada';
    case Durante = 'durante';
    case Entrega = 'entrega';

    public function rotulo(): string
    {
        return match ($this) {
            self::Entrada => 'Na entrada',
            self::Durante => 'Durante o serviço',
            self::Entrega => 'Na entrega',
        };
    }

    /** A cor do selo: entrada é a que protege a oficina de uma reclamação. */
    public function cor(): string
    {
        return match ($this) {
            self::Entrada => 'warning',
            self::Durante => 'primary',
            self::Entrega => 'success',
        };
    }

    /** ['entrada' => 'Na entrada', ...], pronto para um <select>. */
    public static function opcoes(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(fn (self $momento) => $momento->rotulo(), self::cases())
        );
    }
}
