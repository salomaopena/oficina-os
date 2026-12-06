<?php

namespace App\Models\Concerns;

use App\Support\Codigo;

/**
 * Nos endereços, o registro aparece por um código cifrado e nunca pelo número.
 * O Laravel chama getRouteKey() ao montar um link e resolveRouteBinding() ao lê-lo.
 */
trait TemCodigoNaUrl
{
    public function getRouteKey(): string
    {
        return Codigo::cifrar((int) $this->getKey(), static::class);
    }

    public function resolveRouteBinding($value, $field = null)
    {
        $numero = Codigo::decifrar($value, static::class);

        // Código inválido, de outro tipo ou do tempo em que se usava o número: 404.
        return $numero ? $this->resolveRouteBindingQuery($this->newQuery(), $numero)->first() : null;
    }

    /** O código de um número que ainda não está num model (por exemplo, a chave de uma lista). */
    public static function codigoDe(int $numero): string
    {
        return Codigo::cifrar($numero, static::class);
    }

    /** O número a partir de um código que chegou por um formulário ou pelo endereço (?filtro=...). */
    public static function numeroDoCodigo(mixed $codigo): ?int
    {
        return Codigo::decifrar($codigo, static::class);
    }
}
