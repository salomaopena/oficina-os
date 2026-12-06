<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Um orçamento é uma FOTOGRAFIA do que foi proposto: cada envio é uma linha nova.
        Schema::create('orcamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ordem_servico_id')->constrained('ordens_servico')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('total', 10, 2);
            // Impressão digital dos itens no momento do envio: se mudarem, a aprovação não vale mais.
            $table->string('assinatura', 64);
            $table->timestamp('expira_em');
            $table->string('decisao', 10)->nullable();
            $table->timestamp('decidido_em')->nullable();
            // Quem respondeu não tem login: o IP é o rastro que sobra.
            $table->string('decidido_ip', 45)->nullable();
            $table->string('motivo')->nullable();
            $table->timestamps();

            $table->index('ordem_servico_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orcamentos');
    }
};
