<?php

use App\Enums\TipoMovimentacao;
use App\Enums\TipoServico;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * O livro do estoque: cada entrada e cada saída vira uma linha, e nunca se
     * muda uma linha antiga. O número em servicos.estoque tem de ser sempre
     * a soma deste livro.
     */
    public function up(): void
    {
        Schema::create('movimentacoes_estoque', function (Blueprint $table) {
            $table->id();
            $table->foreignId('servico_id')->constrained()->restrictOnDelete();
            $table->string('tipo', 20);
            // Com sinal: entrada é positiva, uso é negativo.
            $table->integer('quantidade');
            // Quanto sobrou depois desta linha.
            $table->unsignedInteger('saldo_apos');
            $table->foreignId('ordem_servico_id')->nullable()->constrained('ordens_servico')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('observacao')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // Quem já tinha estoque antes desta tabela começa com uma linha de "saldo inicial":
        // sem ela, o livro e o número não bateriam.
        DB::table('servicos')
            ->where('tipo', TipoServico::Peca->value)
            ->where('estoque', '>', 0)
            ->get(['id', 'estoque'])
            ->each(fn ($peca) => DB::table('movimentacoes_estoque')->insert([
                'servico_id' => $peca->id,
                'tipo' => TipoMovimentacao::SaldoInicial->value,
                'quantidade' => $peca->estoque,
                'saldo_apos' => $peca->estoque,
                'observacao' => 'Saldo antes do controle de movimentação',
                'created_at' => now(),
            ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('movimentacoes_estoque');
    }
};
