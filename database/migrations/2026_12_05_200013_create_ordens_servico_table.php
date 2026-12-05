<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ordens_servico', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained()->restrictOnDelete();
            $table->foreignId('veiculo_id')->constrained()->restrictOnDelete();
            $table->foreignId('mecanico_id')->constrained()->restrictOnDelete();
            $table->date('data_entrada');
            $table->date('data_saida')->nullable();
            $table->string('status', 20)->default('pendente')->index();
            $table->decimal('total', 10, 2)->default(0);
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ordens_servico');
    }
};
