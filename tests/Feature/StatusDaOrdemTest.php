<?php

use App\Enums\CodigoPerfil;
use App\Enums\StatusOs;
use App\Models\Modelo;
use App\Models\Servico;
use App\Notifications\OrdemConcluida;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Modelo::factory()->create();
    Notification::fake();
});

/** Muda o status pelo mesmo endereço que o botão e o quadro usam. */
function mudar($teste, $ordem, StatusOs $para, ?string $observacao = null)
{
    return $teste->patch("/ordens/{$ordem->getRouteKey()}/status", ['status' => $para->value, 'observacao' => $observacao]);
}

/** Dá à ordem um item, para ela poder ser concluída. */
function comItem($ordem, ?Servico $servico = null)
{
    $servico ??= Servico::factory()->create();
    $ordem->itens()->create(['servico_id' => $servico->id, 'quantidade' => 1, 'preco_unitario' => $servico->preco]);

    return $ordem;
}

describe('o ciclo completo', function () {
    it('vai de pendente a concluída, com histórico e data de saída', function () {
        $admin = entrarComo(CodigoPerfil::Admin);
        $ordem = comItem(umaOrdem());

        mudar($this, $ordem, StatusOs::EmAndamento)->assertSessionHasNoErrors();
        mudar($this, $ordem, StatusOs::Concluida)->assertSessionHasNoErrors();

        $ordem->refresh();

        expect($ordem->status)->toBe(StatusOs::Concluida)
            ->and($ordem->data_saida->isToday())->toBeTrue()
            ->and($ordem->historico)->toHaveCount(2)
            ->and($ordem->historico->last()->user_id)->toBe($admin->id);
    });

    it('avisa o cliente por e-mail só ao concluir', function () {
        entrarComo(CodigoPerfil::Admin);
        $ordem = comItem(umaOrdem());

        mudar($this, $ordem, StatusOs::EmAndamento);
        Notification::assertNothingSent();

        mudar($this, $ordem, StatusOs::Concluida);
        Notification::assertSentTo($ordem->cliente->user, OrdemConcluida::class);
    });

    it('não avisa ninguém ao cancelar', function () {
        entrarComo(CodigoPerfil::Admin);
        $ordem = umaOrdem();

        mudar($this, $ordem, StatusOs::Cancelada, 'Cliente desistiu');

        Notification::assertNothingSent();
    });
});

describe('as regras', function () {
    it('não conclui sem nenhum item', function () {
        entrarComo(CodigoPerfil::Admin);
        $ordem = umaOrdem(['status' => StatusOs::EmAndamento]);

        mudar($this, $ordem, StatusOs::Concluida)->assertSessionHas('erro');

        expect($ordem->fresh()->status)->toBe(StatusOs::EmAndamento);
    });

    it('não pula etapas', function () {
        entrarComo(CodigoPerfil::Admin);
        $ordem = comItem(umaOrdem());

        mudar($this, $ordem, StatusOs::Concluida)->assertSessionHas('erro');

        expect($ordem->fresh()->status)->toBe(StatusOs::Pendente);
    });

    it('não sai de um estado final', function (StatusOs $final) {
        entrarComo(CodigoPerfil::Admin);
        $ordem = umaOrdem(['status' => $final, 'data_saida' => today()]);

        mudar($this, $ordem, StatusOs::EmAndamento)->assertSessionHas('erro');

        expect($ordem->fresh()->status)->toBe($final);
    })->with([StatusOs::Concluida, StatusOs::Cancelada]);

    it('exige o motivo para cancelar', function (?string $motivo) {
        entrarComo(CodigoPerfil::Admin);
        $ordem = umaOrdem();

        mudar($this, $ordem, StatusOs::Cancelada, $motivo)->assertSessionHasErrors('observacao');

        expect($ordem->fresh()->status)->toBe(StatusOs::Pendente);
    })->with(['nulo' => null, 'vazio' => '', 'só espaços' => '   ']);

    it('recusa um status que não existe', function () {
        entrarComo(CodigoPerfil::Admin);
        $ordem = umaOrdem();

        $this->patch("/ordens/{$ordem->getRouteKey()}/status", ['status' => 'voando'])->assertSessionHasErrors('status');
    });

    it('devolve as peças ao estoque ao cancelar', function () {
        entrarComo(CodigoPerfil::Admin);
        $pastilha = Servico::factory()->peca(estoque: 10)->create();
        $ordem = umaOrdem();
        $this->post("/ordens/{$ordem->getRouteKey()}/itens", ['servico_id' => $pastilha->id, 'quantidade' => 4]);
        expect($pastilha->fresh()->estoque)->toBe(6);

        mudar($this, $ordem, StatusOs::Cancelada, 'Sem orçamento');

        expect($pastilha->fresh()->estoque)->toBe(10)
            ->and($ordem->fresh()->itens)->toHaveCount(1); // o registro dos itens continua na ordem
    });
});

describe('quem pode mudar', function () {
    it('o administrador muda qualquer ordem', function () {
        entrarComo(CodigoPerfil::Admin);

        mudar($this, umaOrdem(), StatusOs::EmAndamento)->assertSessionHasNoErrors();
    });

    it('o mecânico muda as ordens dele', function () {
        $mecanico = entrarComo(CodigoPerfil::Mecanico);
        $ordem = umaOrdem(['mecanico_id' => $mecanico->mecanico->id]);

        mudar($this, $ordem, StatusOs::EmAndamento)->assertSessionHasNoErrors();

        expect($ordem->fresh()->status)->toBe(StatusOs::EmAndamento);
    });

    it('o mecânico de apoio também muda a ordem', function () {
        $mecanico = entrarComo(CodigoPerfil::Mecanico);
        $ordem = umaOrdem(); // o responsável é outro
        $ordem->apoio()->attach($mecanico->mecanico->id);

        mudar($this, $ordem, StatusOs::EmAndamento)->assertSessionHasNoErrors();

        expect($ordem->fresh()->status)->toBe(StatusOs::EmAndamento);
    });

    it('o mecânico NÃO muda a ordem de outro mecânico', function () {
        entrarComo(CodigoPerfil::Mecanico);
        $ordem = umaOrdem(); // de outro

        mudar($this, $ordem, StatusOs::EmAndamento)->assertForbidden();

        expect($ordem->fresh()->status)->toBe(StatusOs::Pendente);
    });

    it('atendente e cliente não mudam nada', function (CodigoPerfil $perfil) {
        entrarComo($perfil);
        $ordem = umaOrdem();

        mudar($this, $ordem, StatusOs::EmAndamento)->assertForbidden();
    })->with([CodigoPerfil::Atendente, CodigoPerfil::Cliente]);

    it('visitante vai para o login', function () {
        $ordem = umaOrdem();

        mudar($this, $ordem, StatusOs::EmAndamento)->assertRedirect(route('login'));
    });
});

describe('o quadro Kanban (pede JSON)', function () {
    it('responde com o cartão novo quando dá certo', function () {
        entrarComo(CodigoPerfil::Admin);
        $ordem = umaOrdem();

        $this->patchJson("/ordens/{$ordem->getRouteKey()}/status", ['status' => 'em_andamento'])
            ->assertOk()
            ->assertJsonStructure(['message', 'cartao']);
    });

    it('responde 422 com o motivo quando a regra recusa', function () {
        entrarComo(CodigoPerfil::Admin);
        $ordem = umaOrdem(['status' => StatusOs::EmAndamento]);

        $this->patchJson("/ordens/{$ordem->getRouteKey()}/status", ['status' => 'concluida'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Lance ao menos um serviço ou peça antes de concluir.');
    });

    it('responde 403 a quem não pode, mesmo falando JSON', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();

        $this->patchJson("/ordens/{$ordem->getRouteKey()}/status", ['status' => 'em_andamento'])->assertForbidden();
    });
});
