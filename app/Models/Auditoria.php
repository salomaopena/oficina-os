<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Uma linha da trilha: quem fez o quê, quando. Só se escreve; nunca se corrige. */
#[Table('auditorias')]
class Auditoria extends Model
{
    public const UPDATED_AT = null;

    /** @var array<string, string> o nome estável gravado → o rótulo da tela */
    public const ENTIDADES = [
        'ordem' => 'Ordem de serviço',
        'pagamento' => 'Pagamento',
        'servico' => 'Serviço ou peça',
        'veiculo' => 'Veículo',
        'cliente' => 'Cliente',
        'usuario' => 'Usuário',
        'privilegios' => 'Privilégios',
    ];

    /** @var array<string, string> */
    public const EVENTOS = [
        'criado' => 'Criado',
        'alterado' => 'Alterado',
        'excluido' => 'Excluído',
        'restaurado' => 'Restaurado',
        'apagado' => 'Apagado de vez',
        'exportado' => 'Dados exportados',
        'anonimizado' => 'Dados anonimizados',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('A trilha de auditoria não se altera.'));
        static::deleting(fn () => throw new LogicException('A trilha de auditoria não se apaga.'));
    }

    protected function casts(): array
    {
        return ['mudancas' => 'array'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function entidadeRotulo(): string
    {
        return self::ENTIDADES[$this->entidade] ?? $this->entidade;
    }

    public function eventoRotulo(): string
    {
        return self::EVENTOS[$this->evento] ?? $this->evento;
    }
}
