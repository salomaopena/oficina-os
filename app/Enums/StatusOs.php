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

    /** O nome da cor no Bootstrap. A tela decide como usá-la. */
    public function cor(): string
    {
        return match ($this) {
            self::Pendente => 'warning',
            self::EmAndamento => 'primary',
            self::Concluida => 'success',
            self::Cancelada => 'danger',
        };
    }

    /** O texto do botão que leva a este status. */
    public function acao(): string
    {
        return match ($this) {
            self::Pendente => 'Deixar pendente',
            self::EmAndamento => 'Iniciar serviço',
            self::Concluida => 'Concluir ordem',
            self::Cancelada => 'Cancelar ordem',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::Pendente => 'fa-clock',
            self::EmAndamento => 'fa-wrench',
            self::Concluida => 'fa-circle-check',
            self::Cancelada => 'fa-ban',
        };
    }

    /**
     * As regras do ciclo de vida, num lugar só: para onde dá para ir a partir daqui.
     *
     * @return array<int, self>
     */
    public function transicoes(): array
    {
        return match ($this) {
            self::Pendente => [self::EmAndamento, self::Cancelada],
            self::EmAndamento => [self::Concluida, self::Cancelada],
            self::Concluida, self::Cancelada => [], // estados finais
        };
    }

    public function podeMudarPara(self $novo): bool
    {
        return in_array($novo, $this->transicoes(), true);
    }

    public function estaAberta(): bool
    {
        return $this->transicoes() !== [];
    }

    /** @return array<int, self> */
    public static function abertas(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status) => $status->estaAberta()));
    }
}
