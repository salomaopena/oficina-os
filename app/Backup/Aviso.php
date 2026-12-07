<?php

namespace App\Backup;

use App\Enums\CodigoPerfil;
use App\Models\User;
use App\Notifications\BackupFalhou;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/** Backup que falha em silêncio é pior que não ter backup: dá a sensação de segurança. */
class Aviso
{
    public static function falha(string $etapa, string $motivo): void
    {
        Log::error("Backup falhou ({$etapa}): {$motivo}");

        $admins = User::where('ativo', true)
            ->whereHas('perfisEmVigor', fn ($q) => $q->where('codigo', CodigoPerfil::Admin->value))
            ->get();

        Notification::send($admins, new BackupFalhou($etapa, $motivo));
    }
}
