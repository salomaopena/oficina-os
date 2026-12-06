<?php

namespace App\Enums;

/** Não é gravada: é calculada a partir do total da ordem e dos pagamentos. */
enum SituacaoPagamento: string
{
    case SemValor = 'sem_valor';
    case EmAberto = 'em_aberto';
    case Parcial = 'parcial';
    case Quitado = 'quitado';

    public function rotulo(): string
    {
        return match ($this) {
            self::SemValor => 'Sem valor',
            self::EmAberto => 'Em aberto',
            self::Parcial => 'Parcial',
            self::Quitado => 'Quitado',
        };
    }

    /** O nome da cor no Bootstrap. */
    public function cor(): string
    {
        return match ($this) {
            self::SemValor => 'secondary',
            self::EmAberto => 'warning',
            self::Parcial => 'info',
            self::Quitado => 'success',
        };
    }
}
