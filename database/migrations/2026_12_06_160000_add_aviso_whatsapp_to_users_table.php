<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Consentimento: NULL = não aceitou. A data é a prova de QUANDO a própria pessoa aceitou.
            $table->timestamp('aviso_whatsapp_em')->nullable()->after('telefone');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('aviso_whatsapp_em'));
    }
};
