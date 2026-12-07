<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Quando os dados pessoais foram apagados. Não se desfaz: por isso é uma data, não um "sim/não" que alguém desmarque.
            $table->timestamp('anonimizado_em')->nullable()->after('lembretes_revisao_em');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('anonimizado_em');
        });
    }
};
