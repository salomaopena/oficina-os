<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agendamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained()->cascadeOnDelete();
            $table->foreignId('veiculo_id')->constrained()->cascadeOnDelete();
            // O fim é gravado, não calculado: mudar a duração padrão amanhã não mexe no que já foi marcado.
            $table->dateTime('inicio');
            $table->dateTime('fim');
            $table->string('motivo', 200);
            $table->string('status', 20)->default('agendado');
            // A ordem que nasceu desta visita (quando o cliente chegou).
            $table->foreignId('ordem_servico_id')->nullable()->constrained('ordens_servico')->nullOnDelete();
            $table->foreignId('user_id')->constrained()->comment('quem marcou');
            $table->timestamps();

            // "Quem está marcado neste intervalo?" é a pergunta de toda tela e de toda regra.
            $table->index(['inicio', 'fim']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agendamentos');
    }
};
