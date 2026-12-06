<?php

namespace App\Support;

/**
 * O número do registro nunca vai para o endereço: vai um código opaco.
 *
 * O código é o número CIFRADO com a chave do sistema (AES-256), num único bloco de 16 bytes:
 *
 *     [ número (8 bytes) ][ marca do tipo (8 bytes) ]  --cifra-->  22 letras
 *
 * - Sem a chave ninguém reconstrói um código nem descobre o número.
 * - A "marca do tipo" impede usar o código de um cliente no endereço de um veículo.
 * - Ao decifrar, se a marca não bate, o código foi adulterado: devolvemos null (e o endereço dá 404).
 * - É sempre o mesmo código para o mesmo registro, então os links são estáveis.
 *
 * Isto esconde o número; NÃO substitui a Policy. Quem acerta um código ainda precisa de permissão.
 */
class Codigo
{
    private const CIFRA = 'aes-256-ecb';

    public static function cifrar(int $numero, string $tipo): string
    {
        $cifrado = openssl_encrypt(
            pack('J', $numero).self::marca($tipo),
            self::CIFRA,
            self::chave(),
            OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING,
        );

        return rtrim(strtr(base64_encode($cifrado), '+/', '-_'), '=');
    }

    /** O número, ou null se o código não é válido para este tipo. */
    public static function decifrar(mixed $codigo, string $tipo): ?int
    {
        if (! is_string($codigo) || strlen($codigo) !== 22) {
            return null;
        }

        $bytes = base64_decode(strtr($codigo, '-_', '+/').'==', true);

        if ($bytes === false || strlen($bytes) !== 16) {
            return null;
        }

        $aberto = openssl_decrypt($bytes, self::CIFRA, self::chave(), OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING);

        if ($aberto === false || ! hash_equals(self::marca($tipo), substr($aberto, 8))) {
            return null;
        }

        $numero = unpack('J', $aberto)[1];

        // O último caractere do texto carrega só 2 bits úteis: sem esta conferência, 16 letras diferentes no fim
        // abririam o mesmo registro. Só vale a forma que o sistema mesmo produz.
        if ($numero <= 0 || ! hash_equals(self::cifrar($numero, $tipo), $codigo)) {
            return null;
        }

        return $numero;
    }

    /** Oito bytes que identificam o tipo (a classe do model). */
    private static function marca(string $tipo): string
    {
        return substr(hash('sha256', $tipo, true), 0, 8);
    }

    /** Uma chave só para isto, derivada da chave do sistema: trocar APP_KEY invalida todos os códigos. */
    private static function chave(): string
    {
        $base = (string) config('app.key');

        // Sem APP_KEY, o hmac usaria uma chave que todo mundo conhece e qualquer código poderia ser forjado.
        if ($base === '') {
            throw new \RuntimeException('APP_KEY vazio: sem ele os códigos dos endereços não têm segredo. Rode php artisan key:generate.');
        }

        return hash_hmac('sha256', 'codigo-na-url', $base, true);
    }
}
