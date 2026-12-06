<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Só guarda o que DIFERE do perfil: concedida = 1 dá a mais, 0 retira.
        Schema::create('permissao_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('permissao', 40);
            $table->boolean('concedida');
            $table->timestamps();

            $table->unique(['user_id', 'permissao']);
        });

        // O menu passa a obedecer ao privilégio. Em quem já tem o sistema no ar, preenchemos aqui.
        Schema::table('menus', function (Blueprint $table) {
            $table->string('permissao', 40)->nullable()->after('padrao_ativo');
        });

        foreach ([
            'clientes.index' => 'clientes.ver',
            'veiculos.index' => 'veiculos.ver',
            'marcas.index' => 'marcas.gerir',
            'modelos.index' => 'modelos.gerir',
            'servicos.index' => 'servicos.gerir',
            'estoque.index' => 'estoque.gerir',
            'mecanicos.index' => 'mecanicos.gerir',
            'receber' => 'receber.ver',
            'relatorios.index' => 'relatorios.ver',
            'lixeira.index' => 'lixeira.gerir',
        ] as $rota => $permissao) {
            DB::table('menus')->where('rota', $rota)->update(['permissao' => $permissao]);
        }
    }

    public function down(): void
    {
        Schema::table('menus', fn (Blueprint $table) => $table->dropColumn('permissao'));
        Schema::dropIfExists('permissao_user');
    }
};
