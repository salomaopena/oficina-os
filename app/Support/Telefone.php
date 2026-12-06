<?php

namespace App\Support;

/** O brasileiro digita o telefone de mil jeitos. O WhatsApp quer um só: 55 + DDD + número. */
class Telefone
{
    /**
     * "(11) 98765-4321", "011 98765 4321", "+55 11 98765-4321" viram "5511987654321".
     * Telefone fixo e número que não existe viram null: fixo não recebe WhatsApp.
     */
    public static function paraWhatsApp(?string $telefone): ?string
    {
        $digitos = preg_replace('/\D+/', '', (string) $telefone);

        // "0055..." (prefixo de ligação internacional) e "011..." (prefixo de operadora).
        $digitos = preg_replace('/^00/', '', $digitos);

        if (strlen($digitos) >= 12 && str_starts_with($digitos, '55')) {
            $digitos = substr($digitos, 2);
        }

        if (strlen($digitos) >= 11 && $digitos[0] === '0') {
            $digitos = substr($digitos, 1);
        }

        // Celular antigo, de 8 dígitos: hoje todos têm o 9 na frente.
        if (strlen($digitos) === 10 && in_array($digitos[2], ['6', '7', '8', '9'], true)) {
            $digitos = substr($digitos, 0, 2).'9'.substr($digitos, 2);
        }

        $ddd = (int) substr($digitos, 0, 2);

        if (strlen($digitos) !== 11 || $digitos[2] !== '9' || $ddd < 11 || $ddd > 99) {
            return null;
        }

        return '55'.$digitos;
    }

    /** "5511987654321" vira "(11) 98765-4321", para mostrar na tela. */
    public static function formatar(string $whatsapp): string
    {
        $numero = substr($whatsapp, 2);

        return sprintf('(%s) %s-%s', substr($numero, 0, 2), substr($numero, 2, 5), substr($numero, 7));
    }

    /** "5511987654321" vira "55119****4321": o suficiente para conferir, sem expor o número num arquivo de log. */
    public static function mascarar(string $whatsapp): string
    {
        return substr($whatsapp, 0, 4).str_repeat('*', max(strlen($whatsapp) - 8, 0)).substr($whatsapp, -4);
    }
}
