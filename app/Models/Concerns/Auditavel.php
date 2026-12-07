<?php

namespace App\Models\Concerns;

use App\Auditoria\Trilha;

/**
 * Deixa o modelo na trilha de auditoria. O modelo diz o nome estável da entidade e,
 * se for o caso, quais campos nunca entram ou se os valores podem ser guardados.
 *
 * Só vê o que passa pelo modelo: um `update()` direto na consulta NÃO dispara estes eventos.
 */
trait Auditavel
{
    public static function bootAuditavel(): void
    {
        static::created(fn ($modelo) => Trilha::doModelo('criado', $modelo));
        static::updated(fn ($modelo) => Trilha::doModelo('alterado', $modelo));
        static::deleted(fn ($modelo) => Trilha::doModelo($modelo->isForceDeleting() ? 'apagado' : 'excluido', $modelo));

        if (method_exists(static::class, 'restored')) {
            static::restored(fn ($modelo) => Trilha::doModelo('restaurado', $modelo));
        }
    }

    abstract public function entidadeDaTrilha(): string;

    /** Dado pessoal: a trilha diz QUE o campo mudou, não o que havia nele. */
    public function auditaValores(): bool
    {
        return true;
    }

    /** @return list<string> campos que mudam o tempo todo ou já têm o seu próprio livro (o estoque) */
    public function camposForaDaTrilha(): array
    {
        return [];
    }
}
