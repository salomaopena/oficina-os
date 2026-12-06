<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Quem executou o serviço. Peças não têm executor, e itens antigos ficam sem. */
    public function up(): void
    {
        Schema::table('itens_os', function (Blueprint $table) {
            $table->foreignId('mecanico_id')->nullable()->after('servico_id')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('itens_os', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mecanico_id');
        });
    }
};
