<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fotos_os', function (Blueprint $table) {
            $table->id();
            // Prova do estado do carro: não some junto com a ordem nem com quem tirou.
            $table->foreignId('ordem_servico_id')->constrained('ordens_servico')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            // Caminho dentro do disco PRIVADO. Nunca em public/.
            $table->string('caminho');
            $table->string('momento', 20);
            $table->string('legenda', 120)->nullable();
            $table->timestamps();

            $table->index(['ordem_servico_id', 'momento']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fotos_os');
    }
};
