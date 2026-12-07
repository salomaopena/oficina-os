<?php

namespace App\Auditoria;

use App\Models\Auditoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Escreve a trilha. Cada linha vai na MESMA transação da mudança que descreve:
 * se a mudança for desfeita, a linha some junto, e nunca sobra um registro de algo que não aconteceu.
 */
class Trilha
{
    /** Nunca gravados, nem o "antes" nem o "depois". */
    private const SIGILOSOS = ['password', 'remember_token'];

    /** Mudanças que não dizem nada: carimbos de data. */
    private const RUIDO = ['created_at', 'updated_at', 'deleted_at', 'remember_token'];

    private const LIMITE_DE_TEXTO = 200;

    /** @param array<string, array{0: mixed, 1: mixed}|null>|null $mudancas */
    public static function registrar(string $evento, string $entidade, int $registro, ?array $mudancas = null): Auditoria
    {
        // Quem apaga a PRÓPRIA conta de vez não pode constar como autor: a linha que o aponta quebraria a chave estrangeira.
        $autor = $entidade === 'usuario' && $evento === 'apagado' && $registro === Auth::id() ? null : Auth::id();

        $linha = new Auditoria;
        $linha->forceFill([
            'user_id' => $autor,
            'evento' => $evento,
            'entidade' => $entidade,
            'registro_id' => $registro,
            'mudancas' => $mudancas ?: null,
            'ip' => request()->ip(),
        ])->save();

        return $linha;
    }

    /** O que os eventos do Eloquent chamam. @param  Model&\App\Models\Concerns\Auditavel  $modelo */
    public static function doModelo(string $evento, Model $modelo): void
    {
        $mudancas = match ($evento) {
            'criado' => self::mudancas($modelo, $modelo->getAttributes(), criacao: true),
            'alterado' => self::mudancas($modelo, $modelo->getChanges(), criacao: false),
            default => null,
        };

        // Um "alterado" sem nenhum campo que importe (só o carimbo de data) não vira linha.
        if ($evento === 'alterado' && $mudancas === []) {
            return;
        }

        self::registrar($evento, $modelo->entidadeDaTrilha(), (int) $modelo->getKey(), $mudancas);
    }

    /** @return array<string, array{0: mixed, 1: mixed}|null> */
    private static function mudancas(Model $modelo, array $novos, bool $criacao): array
    {
        $ignorar = [...self::RUIDO, $modelo->getKeyName(), ...$modelo->camposForaDaTrilha()];
        $resultado = [];

        foreach (array_diff_key($novos, array_flip($ignorar)) as $campo => $depois) {
            if ($criacao && $depois === null) {
                continue;
            }

            // Sem valor: só o NOME do campo. É o que fazemos com dado pessoal e com segredo.
            if (in_array($campo, self::SIGILOSOS, true) || ! $modelo->auditaValores()) {
                $resultado[$campo] = null;

                continue;
            }

            $resultado[$campo] = [$criacao ? null : self::texto($modelo->getRawOriginal($campo)), self::texto($depois)];
        }

        return $resultado;
    }

    private static function texto(mixed $valor): mixed
    {
        return is_string($valor) ? Str::limit($valor, self::LIMITE_DE_TEXTO) : $valor;
    }
}
