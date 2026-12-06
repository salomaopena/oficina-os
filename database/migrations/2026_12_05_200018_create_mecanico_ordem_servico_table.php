<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Uma ordem tem UM mecânico responsável (coluna mecanico_id) e, se o carro
     * pedir, outros especialistas de apoio: esta tabela liga a ordem a cada um.
     */
    public function up(): void
    {
        Schema::create('mecanico_ordem_servico', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ordem_servico_id')->constrained('ordens_servico')->cascadeOnDelete();
            $table->foreignId('mecanico_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            // O mesmo mecânico não entra duas vezes na mesma ordem.
            $table->unique(['ordem_servico_id', 'mecanico_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mecanico_ordem_servico');
    }
};
