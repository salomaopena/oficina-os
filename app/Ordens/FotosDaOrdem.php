<?php

namespace App\Ordens;

use App\Enums\MomentoDaFoto;
use App\Exceptions\RegraDaOficina;
use App\Models\FotoOs;
use App\Models\OrdemServico;
use App\Models\User;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * As fotos de uma ordem. O arquivo enviado NUNCA é guardado como veio:
 * é lido como imagem de verdade e gravado de novo. Isso derruba arquivos
 * disfarçados (um script com nome .jpg) e apaga a localização (GPS) das fotos do celular.
 */
class FotosDaOrdem
{
    public const MAXIMO_POR_ORDEM = 20;

    /** O lado maior de uma foto guardada. Foto de celular de 12 MP não precisa mais que isto numa ordem. */
    private const LADO_MAXIMO = 1600;

    /** Acima disto nem abrimos: uma imagem de 20 mil por 20 mil pixels cabe em poucos KB e come a memória. */
    private const PIXELS_MAXIMOS = 40_000_000;

    private const DISCO = 'local';

    /** @param  list<UploadedFile>  $arquivos */
    public function guardar(OrdemServico $ordem, array $arquivos, MomentoDaFoto $momento, ?string $legenda, User $quem): int
    {
        // Lê e recodifica ANTES de abrir a transação: o que falhar não deixa nada para trás.
        $prontas = array_map(fn (UploadedFile $arquivo) => $this->recodificar($arquivo), $arquivos);
        $gravados = [];

        try {
            DB::transaction(function () use ($ordem, $prontas, $momento, $legenda, $quem, &$gravados) {
                $atual = OrdemServico::lockForUpdate()->findOrFail($ordem->id);

                if ($atual->fotos()->count() + count($prontas) > self::MAXIMO_POR_ORDEM) {
                    throw new RegraDaOficina('Cada ordem guarda no máximo '.self::MAXIMO_POR_ORDEM.' fotos.');
                }

                foreach ($prontas as $jpeg) {
                    $caminho = "fotos/{$atual->id}/".Str::ulid().'.jpg';
                    Storage::disk(self::DISCO)->put($caminho, $jpeg);
                    $gravados[] = $caminho;

                    $atual->fotos()->create([
                        'user_id' => $quem->id,
                        'caminho' => $caminho,
                        'momento' => $momento,
                        'legenda' => $legenda,
                    ]);
                }

                $atual->registrarHistorico($atual->status, $atual->status, $quem, count($prontas).' foto(s) '.Str::lower($momento->rotulo()));
            }, attempts: 3);
        } catch (\Throwable $erro) {
            // O banco desfez; os arquivos já gravados teriam ficado órfãos.
            Storage::disk(self::DISCO)->delete($gravados);

            throw $erro;
        }

        return count($prontas);
    }

    public function remover(OrdemServico $ordem, FotoOs $foto, User $quem): void
    {
        DB::transaction(function () use ($ordem, $foto, $quem) {
            $foto->delete();
            $ordem->registrarHistorico($ordem->status, $ordem->status, $quem, 'Foto removida ('.Str::lower($foto->momento->rotulo()).')');
        });

        // Só depois de o banco confirmar: se apagássemos antes e o banco falhasse, restava um registro sem foto.
        Storage::disk(self::DISCO)->delete($foto->caminho);
    }

    /** O JPEG já pronto para guardar (ou um erro de validação legível). */
    private function recodificar(UploadedFile $arquivo): string
    {
        $dados = $this->ler($arquivo);
        $imagem = @imagecreatefromstring($dados);

        if (! $imagem instanceof GdImage) {
            throw new RegraDaOficina("O arquivo {$arquivo->getClientOriginalName()} não é uma imagem válida.");
        }

        $imagem = $this->endireitar($imagem, $dados);
        $imagem = $this->reduzir($imagem);

        ob_start();
        imagejpeg($imagem, null, 82);

        return (string) ob_get_clean();
    }

    private function ler(UploadedFile $arquivo): string
    {
        $dados = (string) file_get_contents($arquivo->getRealPath());
        $medidas = @getimagesizefromstring($dados);

        if ($medidas === false) {
            throw new RegraDaOficina("O arquivo {$arquivo->getClientOriginalName()} não é uma imagem válida.");
        }

        if ($medidas[0] * $medidas[1] > self::PIXELS_MAXIMOS) {
            throw new RegraDaOficina("A imagem {$arquivo->getClientOriginalName()} é grande demais em pixels.");
        }

        return $dados;
    }

    /** O celular grava a foto deitada e uma etiqueta (EXIF) diz como girar. Giramos de verdade e a etiqueta se perde. */
    private function endireitar(GdImage $imagem, string $dados): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $imagem;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($dados));
        $graus = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $graus ? (imagerotate($imagem, $graus, 0) ?: $imagem) : $imagem;
    }

    private function reduzir(GdImage $imagem): GdImage
    {
        $maior = max(imagesx($imagem), imagesy($imagem));

        if ($maior <= self::LADO_MAXIMO) {
            return $imagem;
        }

        $escala = self::LADO_MAXIMO / $maior;

        return imagescale($imagem, (int) round(imagesx($imagem) * $escala)) ?: $imagem;
    }
}
