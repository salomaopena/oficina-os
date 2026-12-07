<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A trilha só cresce: não tem updated_at, e o modelo recusa alterar ou apagar uma linha.
        Schema::create('auditorias', function (Blueprint $table) {
            $table->id();
            // Quem fez. Nulo = o sistema (comando, seeder). Se a conta for apagada, a linha fica.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('evento', 20);
            // Um nome estável ("ordem"), nunca o nome da classe PHP: renomear a classe não pode orfanar o histórico.
            $table->string('entidade', 30);
            $table->unsignedBigInteger('registro_id');
            // {campo: [antes, depois]}; {campo: null} quando o valor não pode ser guardado.
            $table->json('mudancas')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entidade', 'registro_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditorias');
    }
};
