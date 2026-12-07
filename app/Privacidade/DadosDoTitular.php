<?php

namespace App\Privacidade;

use App\Auditoria\Trilha;
use App\Enums\CodigoPerfil;
use App\Enums\StatusDoAgendamento;
use App\Enums\StatusOs;
use App\Exceptions\RegraDaOficina;
use App\Models\Agendamento;
use App\Models\Avaliacao;
use App\Models\Cliente;
use App\Models\Orcamento;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Os direitos da pessoa sobre os próprios dados (LGPD, art. 18): receber uma cópia e pedir que sejam apagados.
 *
 * Apagar de verdade, aqui, é ANONIMIZAR: a oficina é obrigada a guardar o que é fiscal e financeiro
 * (ordens, valores, pagamentos), então some o que identifica a pessoa e fica o que a oficina precisa guardar.
 */
class DadosDoTitular
{
    /** @return array<string, mixed> tudo o que a oficina guarda DESTA pessoa, e nada de outras */
    public function exportar(User $usuario): array
    {
        $cliente = $usuario->cliente;

        $ordens = $cliente
            ? $cliente->ordens()->with(['veiculo.modelo.marca', 'itens.servico', 'pagamentos', 'orcamentos', 'avaliacao'])->orderBy('id')->get()
            : collect();

        return [
            'gerado_em' => now()->toIso8601String(),
            'conta' => [
                'nome' => $usuario->name,
                'email' => $usuario->email,
                'telefone' => $usuario->telefone,
                'endereco' => $usuario->endereco,
                'criada_em' => $usuario->created_at?->toIso8601String(),
                'consentimentos' => [
                    'aviso_por_whatsapp_desde' => $usuario->aviso_whatsapp_em?->toIso8601String(),
                    'lembretes_de_revisao_desde' => $usuario->lembretes_revisao_em?->toIso8601String(),
                ],
            ],
            'cliente' => $cliente ? ['documento' => $cliente->documento] : null,
            'veiculos' => $cliente
                ? $cliente->veiculos()->with('modelo.marca')->orderBy('id')->get()->map(fn ($v) => [
                    'placa' => $v->placa,
                    'descricao' => $v->descricao,
                    'ano' => $v->ano,
                    'km_atual' => $v->km_atual,
                ])->all()
                : [],
            'ordens_de_servico' => $ordens->map(fn ($o) => [
                'numero' => $o->id,
                'veiculo' => $o->veiculo->placa,
                'entrada' => $o->data_entrada?->toDateString(),
                'saida' => $o->data_saida?->toDateString(),
                'situacao' => $o->status->rotulo(),
                'total' => (float) $o->total,
                'relato' => $o->observacoes,
                'itens' => $o->itens->map(fn ($i) => [
                    'descricao' => $i->servico->nome,
                    'quantidade' => $i->quantidade,
                    'preco_unitario' => (float) $i->preco_unitario,
                ])->all(),
                'pagamentos' => $o->pagamentos->map(fn ($p) => [
                    'valor' => (float) $p->valor,
                    'forma' => $p->forma->value,
                    'pago_em' => $p->pago_em?->toDateString(),
                ])->all(),
                'orcamentos' => $o->orcamentos->map(fn ($q) => [
                    'total' => (float) $q->total,
                    'decisao' => $q->decisao,
                    'decidido_em' => $q->decidido_em?->toIso8601String(),
                    'endereco_ip' => $q->decidido_ip,
                    'motivo' => $q->motivo,
                ])->all(),
                'avaliacao' => $o->avaliacao ? [
                    'nota' => $o->avaliacao->nota,
                    'comentario' => $o->avaliacao->comentario,
                ] : null,
            ])->all(),
            'agendamentos' => $cliente
                ? Agendamento::where('cliente_id', $cliente->id)->with('veiculo')->orderBy('inicio')->get()->map(fn ($a) => [
                    'inicio' => $a->inicio->toIso8601String(),
                    'veiculo' => $a->veiculo->placa,
                    'motivo' => $a->motivo,
                    'situacao' => $a->status->value,
                ])->all()
                : [],
        ];
    }

    /** @throws RegraDaOficina quando a anonimização não pode (ou já foi) feita */
    public function anonimizar(Cliente $cliente): void
    {
        $caminhoDoAvatar = null;

        DB::transaction(function () use ($cliente, &$caminhoDoAvatar) {
            // Trancamos a conta: dois pedidos ao mesmo tempo esperam a vez, e o segundo encontra "já anonimizado".
            $usuario = User::withTrashed()->lockForUpdate()->findOrFail($cliente->user_id);

            if ($usuario->anonimizado_em !== null) {
                throw new RegraDaOficina('Os dados deste cliente já foram anonimizados.');
            }

            // Quem também é da equipe (administrador, atendente, mecânico) tem outra relação com a oficina: não é só cliente.
            $temOutroPerfil = $usuario->perfisEmVigor()->pluck('codigo')
                ->contains(fn ($codigo) => ($codigo instanceof CodigoPerfil ? $codigo->value : $codigo) !== CodigoPerfil::Cliente->value);

            if ($temOutroPerfil || $usuario->mecanico()->exists()) {
                throw new RegraDaOficina('Esta pessoa também trabalha na oficina: a conta não pode ser anonimizada por aqui.');
            }

            if ($cliente->ordens()->whereIn('status', [StatusOs::Pendente, StatusOs::EmAndamento])->exists()) {
                throw new RegraDaOficina('Há ordem de serviço em aberto. Conclua ou cancele antes de anonimizar.');
            }

            $idsDasOrdens = $cliente->ordens()->pluck('id');
            $emailDeAntes = $usuario->email;
            $caminhoDoAvatar = $usuario->avatar;

            // Quem anonimiza a pessoa não vai mais vê-la chegar: os horários que ainda estavam marcados caem.
            Agendamento::where('cliente_id', $cliente->id)
                ->where('status', StatusDoAgendamento::Agendado)
                ->get()
                ->each(fn (Agendamento $a) => $a->forceFill(['status' => StatusDoAgendamento::Cancelado])->save());

            $usuario->forceFill([
                'name' => 'Cliente anonimizado',
                'email' => "anonimizado-{$usuario->id}@anonimizado.invalid",
                'telefone' => null,
                'endereco' => null,
                'avatar' => null,
                'ativo' => false,
                // Uma senha que ninguém conhece, para a conta não poder mais entrar.
                'password' => Str::random(64),
                'remember_token' => null,
                'aviso_whatsapp_em' => null,
                'lembretes_revisao_em' => null,
                'anonimizado_em' => now(),
            ])->save();

            $cliente->forceFill(['documento' => null])->save();

            // O que identifica a pessoa e vive FORA do cadastro: o IP de quem aprovou o orçamento, o texto livre
            // da avaliação, as sessões abertas, o pedido de nova senha e o IP das ações na trilha.
            Orcamento::whereIn('ordem_servico_id', $idsDasOrdens)->update(['decidido_ip' => null]);
            Avaliacao::whereIn('ordem_servico_id', $idsDasOrdens)->update(['comentario' => null]);

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $usuario->id)->delete();
            }
            DB::table('password_reset_tokens')->where('email', $emailDeAntes)->delete();

            // A ÚNICA exceção à regra "a trilha não se altera", e é pelo query builder de propósito.
            DB::table('auditorias')->where('user_id', $usuario->id)->update(['ip' => null]);

            Trilha::registrar('anonimizado', 'cliente', $cliente->id);
        });

        if ($caminhoDoAvatar) {
            Storage::disk('public')->delete($caminhoDoAvatar);
        }

        // Só depois de confirmada: o livro não pode registrar um esquecimento que a transação desfez.
        // Se o disco falhar aqui a pessoa JÁ foi anonimizada, então avisamos o log e seguimos.
        try {
            app(LivroDeEsquecidos::class)->anotar($cliente->id);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
