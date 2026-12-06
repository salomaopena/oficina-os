<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagamentos', function (Blueprint $table) {
            $table->id();
            // Dinheiro que entrou nunca some junto com a ordem: restrict, não cascade.
            $table->foreignId('ordem_servico_id')->constrained('ordens_servico')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('valor', 10, 2);
            $table->string('forma', 20);
            $table->date('pago_em');
            $table->string('observacao')->nullable();
            $table->timestamps();
            // Estorno: o registro continua no banco, só deixa de contar.
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagamentos');
    }
};
