<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('telefone', 20)->nullable()->after('email');
            $table->string('endereco')->nullable()->after('telefone');
            $table->string('avatar')->nullable()->after('endereco');
            $table->boolean('ativo')->default(true)->after('avatar');
            $table->timestamp('ultimo_acesso_em')->nullable()->after('ativo');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['telefone', 'endereco', 'avatar', 'ativo', 'ultimo_acesso_em']);
            $table->dropSoftDeletes();
        });
    }
};
