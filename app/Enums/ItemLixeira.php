<?php

namespace App\Enums;

use App\Models\Cliente;
use App\Models\Marca;
use App\Models\Mecanico;
use App\Models\Modelo;
use App\Models\Servico;
use App\Models\User;
use App\Models\Veiculo;
use Illuminate\Database\Eloquent\Model;

/** Tudo o que pode ser restaurado. O valor é o que aparece no endereço. */
enum ItemLixeira: string
{
    case Usuarios = 'usuarios';
    case Clientes = 'clientes';
    case Veiculos = 'veiculos';
    case Marcas = 'marcas';
    case Modelos = 'modelos';
    case Servicos = 'servicos';
    case Mecanicos = 'mecanicos';

    public function rotulo(): string
    {
        return match ($this) {
            self::Usuarios => 'Usuários',
            self::Clientes => 'Clientes',
            self::Veiculos => 'Veículos',
            self::Marcas => 'Marcas',
            self::Modelos => 'Modelos',
            self::Servicos => 'Serviços e peças',
            self::Mecanicos => 'Mecânicos',
        };
    }

    /** @return class-string<Model> */
    public function classe(): string
    {
        return match ($this) {
            self::Usuarios => User::class,
            self::Clientes => Cliente::class,
            self::Veiculos => Veiculo::class,
            self::Marcas => Marca::class,
            self::Modelos => Modelo::class,
            self::Servicos => Servico::class,
            self::Mecanicos => Mecanico::class,
        };
    }

    /** Relacionamentos necessários para descrever o item sem consultas escondidas. */
    public function relacoes(): array
    {
        return match ($this) {
            self::Clientes, self::Mecanicos => ['user'],
            self::Veiculos => ['modelo.marca', 'cliente.user'],
            self::Modelos => ['marca'],
            default => [],
        };
    }

    public function nomeDe(Model $item): string
    {
        return match ($this) {
            self::Usuarios => $item->name,
            self::Clientes, self::Mecanicos => $item->user->name,
            self::Veiculos => "{$item->placa} - {$item->descricao}",
            self::Modelos => "{$item->marca->nome} {$item->nome}",
            default => $item->nome,
        };
    }

    /** Motivo que impede a restauração, ou null se está liberada. */
    public function impedimento(Model $item): ?string
    {
        return match ($this) {
            self::Clientes, self::Mecanicos => $item->user->trashed() ? 'Restaure o usuário primeiro.' : null,
            self::Veiculos => match (true) {
                $item->cliente->trashed() => 'Restaure o cliente primeiro.',
                $item->modelo->trashed() => 'Restaure o modelo primeiro.',
                default => null,
            },
            self::Modelos => $item->marca->trashed() ? 'Restaure a marca primeiro.' : null,
            default => null,
        };
    }
}
