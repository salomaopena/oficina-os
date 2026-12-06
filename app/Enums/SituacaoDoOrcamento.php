<?php

namespace App\Enums;

enum SituacaoDoOrcamento: string
{
    case Aguardando = 'aguardando';
    case Aprovado = 'aprovado';
    case Recusado = 'recusado';
    case Vencido = 'vencido';
    case Desatualizado = 'desatualizado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Aguardando => 'Aguardando o cliente',
            self::Aprovado => 'Aprovado pelo cliente',
            self::Recusado => 'Recusado pelo cliente',
            self::Vencido => 'Link vencido',
            self::Desatualizado => 'Itens mudaram depois do envio',
        };
    }

    public function cor(): string
    {
        return match ($this) {
            self::Aguardando => 'warning',
            self::Aprovado => 'success',
            self::Recusado => 'danger',
            self::Vencido, self::Desatualizado => 'secondary',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::Aguardando => 'fa-hourglass-half',
            self::Aprovado => 'fa-circle-check',
            self::Recusado => 'fa-circle-xmark',
            self::Vencido => 'fa-clock',
            self::Desatualizado => 'fa-triangle-exclamation',
        };
    }
}
