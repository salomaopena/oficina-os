<?php

use App\Enums\CodigoPerfil;
use App\Enums\MomentoDaFoto;
use App\Enums\Permissao;
use App\Enums\StatusOs;
use App\Models\FotoOs;
use App\Models\OrdemServico;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
});

/** Envia fotos para uma ordem, como a tela faz. */
function enviarFotos(OrdemServico $ordem, array $arquivos, array $extra = [])
{
    return test()->post("/ordens/{$ordem->getRouteKey()}/fotos", [
        'fotos' => $arquivos,
        'momento' => 'entrada',
        ...$extra,
    ]);
}

/** Uma foto de verdade, com o tamanho pedido. */
function foto(string $nome = 'carro.jpg', int $largura = 800, int $altura = 600): UploadedFile
{
    return UploadedFile::fake()->image($nome, $largura, $altura);
}

/** Um JPEG real com uma etiqueta EXIF (a de GPS do celular) e um script colado no fim. */
function fotoComSegredos(): UploadedFile
{
    ob_start();
    imagejpeg(imagecreatetruecolor(40, 30));
    $jpeg = ob_get_clean();

    $exif = "Exif\0\0".str_repeat('GPS-LATITUDE-SECRETA', 3);
    $segmento = "\xFF\xE1".pack('n', strlen($exif) + 2).$exif;
    $arquivo = tempnam(sys_get_temp_dir(), 'foto').'.jpg';
    file_put_contents($arquivo, substr($jpeg, 0, 2).$segmento.substr($jpeg, 2)."<?php system('id'); ?>");

    return new UploadedFile($arquivo, 'foto.jpg', 'image/jpeg', null, true);
}

/** Um JPEG deitado (40x30) com a etiqueta EXIF "gire 90°", como o celular grava a foto em pé. */
function fotoDeitada(): UploadedFile
{
    ob_start();
    imagejpeg(imagecreatetruecolor(40, 30));
    $jpeg = ob_get_clean();

    // Cabeçalho TIFF (ordem "MM") e uma só entrada: Orientation (0x0112) = 6.
    $tiff = hex2bin('4d4d002a00000008'.'0001'.'0112000300000001'.'00060000'.'00000000');
    $exif = 'Exif'.hex2bin('0000').$tiff;
    $arquivo = tempnam(sys_get_temp_dir(), 'foto').'.jpg';
    file_put_contents($arquivo, substr($jpeg, 0, 2).hex2bin('ffe1').pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2));

    return new UploadedFile($arquivo, 'em-pe.jpg', 'image/jpeg', null, true);
}

/** Um PNG que PROMETE 30 mil x 30 mil pixels e quase não tem dados: pesa bytes, comeria a memória. */
function pngGigante(): UploadedFile
{
    $ihdr = pack('NNCCCCC', 30000, 30000, 8, 2, 0, 0, 0);
    $chunk = fn (string $tipo, string $dados) => pack('N', strlen($dados)).$tipo.$dados.pack('N', crc32($tipo.$dados));
    $arquivo = tempnam(sys_get_temp_dir(), 'png').'.png';
    file_put_contents($arquivo, "\x89PNG\r\n\x1a\n".$chunk('IHDR', $ihdr).$chunk('IEND', ''));

    return new UploadedFile($arquivo, 'gigante.png', 'image/png', null, true);
}

describe('enviar fotos', function () {
    it('a equipe envia, e cada foto fica guardada e registrada', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();

        enviarFotos($ordem, [foto('a.jpg'), foto('b.png')], ['legenda' => '  arranhão   na porta '])
            ->assertRedirect()
            ->assertSessionHas('sucesso', '2 fotos enviadas.');

        $fotos = $ordem->fotos()->get();

        expect($fotos)->toHaveCount(2)
            ->and($fotos[0]->legenda)->toBe('arranhão na porta')
            ->and($fotos[0]->momento)->toBe(MomentoDaFoto::Entrada)
            ->and($fotos[0]->user_id)->toBe($atendente->id);

        foreach ($fotos as $f) {
            Storage::disk('local')->assertExists($f->caminho);
        }

        expect($ordem->historico()->reorder('id', 'desc')->first()->observacao)->toContain('2 foto(s)');
    });

    it('o nome que o usuário deu ao arquivo nunca vira nome de arquivo', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();

        enviarFotos($ordem, [foto('../../shell.php.jpg')])->assertSessionHasNoErrors();

        $caminho = $ordem->fotos()->first()->caminho;

        expect($caminho)->toMatch('#^fotos/\d+/[0-9A-Z]{26}\.jpg$#')
            ->and($caminho)->not->toContain('shell');
    });

    it('as fotos ficam fora de public: só passam pelo controle de acesso', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();

        enviarFotos($ordem, [foto()]);

        expect(Storage::disk('public')->allFiles())->toBeEmpty()
            ->and(Storage::disk('local')->allFiles())->toHaveCount(1);
    });

    it('guarda a foto de novo: sem GPS e sem o script colado no fim', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();
        $original = fotoComSegredos();

        expect(file_get_contents($original->getRealPath()))->toContain('GPS-LATITUDE-SECRETA')->toContain('<?php');

        enviarFotos($ordem, [$original])->assertSessionHasNoErrors();

        $guardado = Storage::disk('local')->get($ordem->fotos()->first()->caminho);

        expect($guardado)->not->toContain('GPS-LATITUDE-SECRETA')
            ->not->toContain('<?php')
            ->and(getimagesizefromstring($guardado)['mime'])->toBe('image/jpeg');
    });

    it('reduz a foto grande', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();

        enviarFotos($ordem, [foto('grande.jpg', 4000, 3000)]);

        [$largura, $altura] = getimagesizefromstring(Storage::disk('local')->get($ordem->fotos()->first()->caminho));

        expect(max($largura, $altura))->toBe(1600);
    });

    it('gira a foto deitada de verdade, porque a etiqueta do celular se perde', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();

        enviarFotos($ordem, [fotoDeitada()])->assertSessionHasNoErrors();

        [$largura, $altura] = getimagesizefromstring(Storage::disk('local')->get($ordem->fotos()->first()->caminho));

        expect([$largura, $altura])->toBe([30, 40]);
    });

    it('se o banco falha no meio, não sobra arquivo órfão', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();
        $ativo = true;
        $contagem = 0;

        FotoOs::creating(function () use (&$ativo, &$contagem) {
            if ($ativo && ++$contagem === 2) {
                throw new RuntimeException('o banco caiu');
            }
        });

        try {
            $this->withoutExceptionHandling();

            expect(fn () => enviarFotos($ordem, [foto(), foto()]))->toThrow(RuntimeException::class, 'o banco caiu');
        } finally {
            $ativo = false;
        }

        expect(FotoOs::count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBeEmpty();
    });

    it('recusa o que não é imagem, sem guardar nada', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();

        // Primeira barreira: a extensão e o tipo.
        enviarFotos($ordem, [UploadedFile::fake()->create('notas.txt', 1, 'text/plain')])->assertSessionHasErrors('fotos.0');

        expect(FotoOs::count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBeEmpty();
    });

    it('recusa um script com nome de foto: a segunda barreira lê o conteúdo', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();

        $falsa = UploadedFile::fake()->createWithContent('foto.jpg', '<?php echo "oi"; ?>');

        // Se o tipo declarado passar, quem barra é a leitura da imagem.
        enviarFotos($ordem, [$falsa])->assertRedirect();

        expect(FotoOs::count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBeEmpty();
    });

    it('recusa a imagem que promete pixels demais, antes de abri-la', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();

        enviarFotos($ordem, [pngGigante()])->assertSessionHas('erro', fn ($erro) => str_contains($erro, 'grande demais em pixels'));

        expect(FotoOs::count())->toBe(0);
    });

    it('se uma das fotos é inválida, nenhuma é guardada', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();

        enviarFotos($ordem, [foto(), pngGigante()])->assertSessionHas('erro');

        expect(FotoOs::count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBeEmpty();
    });

    it('limita a 5 fotos por envio e 20 por ordem', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();

        enviarFotos($ordem, array_map(fn () => foto(), range(1, 6)))->assertSessionHasErrors('fotos');

        foreach (range(1, 4) as $_) {
            enviarFotos($ordem, array_map(fn () => foto(), range(1, 5)));
        }
        expect($ordem->fotos()->count())->toBe(20);

        enviarFotos($ordem, [foto()])->assertSessionHas('erro');

        expect($ordem->fotos()->count())->toBe(20)->and(Storage::disk('local')->allFiles())->toHaveCount(20);
    });

    it('exige foto e um momento válido', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();

        $this->post("/ordens/{$ordem->getRouteKey()}/fotos", ['momento' => 'entrada'])->assertSessionHasErrors('fotos');
        enviarFotos($ordem, [foto()], ['momento' => 'ontem'])->assertSessionHasErrors('momento');
    });
});

describe('quem pode enviar', function () {
    it('o mecânico da ordem envia, o de fora não', function () {
        $mecanico = entrarComo(CodigoPerfil::Mecanico);
        $minha = umaOrdem(['mecanico_id' => $mecanico->mecanico->id]);
        $deOutro = umaOrdem();

        enviarFotos($minha, [foto()])->assertSessionHasNoErrors();
        enviarFotos($deOutro, [foto()])->assertForbidden();

        expect($minha->fotos()->count())->toBe(1)->and($deOutro->fotos()->count())->toBe(0);
    });

    it('o cliente não envia, nem na própria ordem', function () {
        $cliente = entrarComo(CodigoPerfil::Cliente);
        $ordem = umaOrdem(['cliente_id' => $cliente->cliente->id]);

        enviarFotos($ordem, [foto()])->assertForbidden();
    });

    it('o privilégio retirado fecha o envio', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $atendente->ajustesDePermissao()->create(['permissao' => Permissao::FotosEnviar->value, 'concedida' => false]);
        $ordem = umaOrdem();

        enviarFotos($ordem, [foto()])->assertForbidden();
    });

    it('ordem cancelada não recebe foto nova', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem(['status' => StatusOs::Cancelada]);

        enviarFotos($ordem, [foto()])->assertForbidden();
    });

    it('ordem já entregue ainda recebe: é a foto da entrega', function () {
        entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem(['status' => StatusOs::Concluida, 'data_saida' => today()]);

        enviarFotos($ordem, [foto()], ['momento' => 'entrega'])->assertSessionHasNoErrors();

        expect($ordem->fotos()->first()->momento)->toBe(MomentoDaFoto::Entrega);
    });
});

describe('quem pode ver', function () {
    beforeEach(function () {
        $this->dono = usuarioCom(CodigoPerfil::Cliente);
        $this->ordem = umaOrdem(['cliente_id' => $this->dono->cliente->id]);

        $this->actingAs(usuarioCom(CodigoPerfil::Atendente));
        enviarFotos($this->ordem, [foto()]);
        $this->foto = $this->ordem->fotos()->first();
        $this->endereco = "/ordens/{$this->ordem->getRouteKey()}/fotos/{$this->foto->getRouteKey()}";
    });

    it('a equipe e o dono do carro veem, como imagem e sem cache compartilhado', function (string $perfil) {
        $this->actingAs($perfil === 'dono' ? $this->dono : usuarioCom(CodigoPerfil::Atendente));

        $this->get($this->endereco)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Aparece na página, nunca baixa como arquivo estranho.
        expect($this->get($this->endereco)->headers->get('Content-Disposition'))->toStartWith('inline');

        expect($this->get($this->endereco)->headers->get('Cache-Control'))->toContain('private')->toContain('no-cache');
    })->with(['dono', 'equipe']);

    it('o mecânico da ordem vê', function () {
        $mecanico = usuarioCom(CodigoPerfil::Mecanico);
        $this->ordem->update(['mecanico_id' => $mecanico->mecanico->id]);

        $this->actingAs($mecanico)->get($this->endereco)->assertOk();
    });

    it('outro cliente e um mecânico de fora não veem', function (CodigoPerfil $perfil) {
        $this->actingAs(usuarioCom($perfil))->get($this->endereco)->assertForbidden();
    })->with([CodigoPerfil::Cliente, CodigoPerfil::Mecanico]);

    it('quem não entrou vai para o login', function () {
        auth()->logout();

        $this->get($this->endereco)->assertRedirect('/login');
    });

    it('a foto de uma ordem não abre pelo endereço de outra', function () {
        $outra = umaOrdem(['cliente_id' => $this->dono->cliente->id]);

        $this->actingAs($this->dono)
            ->get("/ordens/{$outra->getRouteKey()}/fotos/{$this->foto->getRouteKey()}")
            ->assertNotFound();
    });

    it('o número do banco no endereço não abre nada', function () {
        $this->actingAs($this->dono)
            ->get("/ordens/{$this->ordem->getRouteKey()}/fotos/{$this->foto->id}")
            ->assertNotFound();
    });

    it('a página da ordem mostra a foto, e o nome de quem tirou só a quem trabalha na ordem', function () {
        $this->actingAs($this->dono)
            ->get("/ordens/{$this->ordem->getRouteKey()}")
            ->assertOk()
            ->assertSee($this->endereco)
            ->assertDontSee($this->foto->enviadaPor->name);

        $this->actingAs(usuarioCom(CodigoPerfil::Atendente))
            ->get("/ordens/{$this->ordem->getRouteKey()}")
            ->assertSee($this->foto->enviadaPor->name);
    });
});

describe('excluir fotos', function () {
    it('o administrador remove: o registro e o arquivo', function () {
        entrarComo(CodigoPerfil::Admin);
        $ordem = umaOrdem();
        enviarFotos($ordem, [foto()]);
        $foto = $ordem->fotos()->first();

        $this->delete("/ordens/{$ordem->getRouteKey()}/fotos/{$foto->getRouteKey()}")->assertRedirect();

        expect(FotoOs::count())->toBe(0);
        Storage::disk('local')->assertMissing($foto->caminho);
        expect($ordem->historico()->reorder('id', 'desc')->first()->observacao)->toContain('Foto removida');
    });

    it('o atendente não remove, a menos que recebesse o privilégio', function () {
        $atendente = entrarComo(CodigoPerfil::Atendente);
        $ordem = umaOrdem();
        enviarFotos($ordem, [foto()]);
        $foto = $ordem->fotos()->first();
        $endereco = "/ordens/{$ordem->getRouteKey()}/fotos/{$foto->getRouteKey()}";

        $this->delete($endereco)->assertForbidden();
        expect(FotoOs::count())->toBe(1);

        $atendente->ajustesDePermissao()->create(['permissao' => Permissao::FotosExcluir->value, 'concedida' => true]);
        Once::flush();

        $this->delete($endereco)->assertRedirect();
        expect(FotoOs::count())->toBe(0);
    });

    it('não apaga a foto de outra ordem pelo endereço de uma', function () {
        entrarComo(CodigoPerfil::Admin);
        $minha = umaOrdem();
        $outra = umaOrdem();
        enviarFotos($outra, [foto()]);
        $foto = $outra->fotos()->first();

        $this->delete("/ordens/{$minha->getRouteKey()}/fotos/{$foto->getRouteKey()}")->assertNotFound();

        expect(FotoOs::count())->toBe(1);
        Storage::disk('local')->assertExists($foto->caminho);
    });
});
