<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agendamentos', function (Blueprint $table) {
            // Quando o lembrete saiu. Nulo = ainda não saiu.
            $table->timestamp('lembrete_enviado_em')->nullable()->after('status');
        });

        Schema::table('veiculos', function (Blueprint $table) {
            // O último lembrete de revisão deste carro: de tempos em tempos, não todo dia.
            $table->timestamp('lembrete_revisao_em')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            // Consentimento próprio para lembretes de revisão. É um aviso comercial, não do serviço em andamento.
            $table->timestamp('lembretes_revisao_em')->nullable()->after('aviso_whatsapp_em');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('lembretes_revisao_em'));
        Schema::table('veiculos', fn (Blueprint $table) => $table->dropColumn('lembrete_revisao_em'));
        Schema::table('agendamentos', fn (Blueprint $table) => $table->dropColumn('lembrete_enviado_em'));
    }
};
