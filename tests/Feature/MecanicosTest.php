<?php

use App\Enums\CodigoPerfil;
use App\Enums\StatusOs;
use App\Models\Especialidade;
use App\Models\Mecanico;
use App\Models\Perfil;
use App\Models\User;

describe('pesquisa de usuários para o cadastro de mecânico', function () {
    beforeEach(fn () => entrarComo(CodigoPerfil::Admin));

    it('acha pelo nome ou pelo e-mail', function () {
        User::factory()->create(['name' => 'Joana Silva', 'email' => 'joana@exemplo.com']);

        $this->getJson('/usuarios/buscar?termo=Joana')->assertOk()->assertJsonFragment(['nome' => 'Joana Silva']);
        $this->getJson('/usuarios/buscar?termo=joana@exemplo')->assertOk()->assertJsonFragment(['detalhe' => 'joana@exemplo.com']);
    });

    it('não oferece quem já é mecânico, nem quem está na lixeira de mecânicos', function () {
        $ativo = usuarioCom(CodigoPerfil::Mecanico);
        $apagado = usuarioCom(CodigoPerfil::Mecanico);
        $apagado->mecanico->delete();

        foreach ([$ativo, $apagado] as $usuario) {
            $this->getJson('/usuarios/buscar?termo='.$usuario->email)->assertOk()->assertExactJson([]);
        }
    });

    it('limita a 10 resultados e exige pelo menos 2 letras', function () {
        User::factory()->count(15)->create(['name' => 'Maria Teste']);

        $this->getJson('/usuarios/buscar?termo=Maria Teste')->assertOk()->assertJsonCount(10);
        $this->getJson('/usuarios/buscar?termo=a')->assertStatus(422);
    });
});

it('cadastra o mecânico escolhido na pesquisa e dá a ele o perfil', function () {
    entrarComo(CodigoPerfil::Admin);
    // O perfil existe no banco real (seeder); aqui o criamos.
    Perfil::firstOrCreate(['codigo' => CodigoPerfil::Mecanico->value], ['nome' => 'Mecânico']);
    $pessoa = User::factory()->create();

    $this->post('/mecanicos', [
        'user_id' => $pessoa->id,
        'especialidade_id' => Especialidade::create(['nome' => 'Freios'])->id,
        'nivel' => 'pleno',
    ])->assertRedirect(route('mecanicos.index'));

    expect(Mecanico::where('user_id', $pessoa->id)->exists())->toBeTrue()
        ->and($pessoa->fresh()->temPerfil(CodigoPerfil::Mecanico))->toBeTrue();
});

it('não deixa quem não é admin pesquisar usuários', function (CodigoPerfil $perfil) {
    entrarComo($perfil);

    $this->getJson('/usuarios/buscar?termo=Maria')->assertForbidden();
})->with([CodigoPerfil::Atendente, CodigoPerfil::Mecanico, CodigoPerfil::Cliente]);

describe('excluir mecânico', function () {
    beforeEach(fn () => entrarComo(CodigoPerfil::Admin));

    it('recusa quem é responsável por uma ordem aberta', function () {
        $ordem = umaOrdem();

        $this->delete("/mecanicos/{$ordem->mecanico->getRouteKey()}")->assertSessionHas('erro');

        expect(Mecanico::find($ordem->mecanico_id))->not->toBeNull();
    });

    it('recusa quem é apoio de uma ordem aberta', function () {
        $apoio = usuarioCom(CodigoPerfil::Mecanico)->mecanico;
        umaOrdem()->apoio()->attach($apoio->id);

        $this->delete("/mecanicos/{$apoio->getRouteKey()}")->assertSessionHas('erro');

        expect(Mecanico::find($apoio->id))->not->toBeNull();
    });

    it('exclui quem só apareceu em ordens já encerradas', function () {
        $apoio = usuarioCom(CodigoPerfil::Mecanico)->mecanico;
        umaOrdem(['status' => StatusOs::Concluida, 'data_saida' => today()])->apoio()->attach($apoio->id);

        $this->delete("/mecanicos/{$apoio->getRouteKey()}")->assertSessionHas('sucesso');

        expect(Mecanico::find($apoio->id))->toBeNull();
    });
});
