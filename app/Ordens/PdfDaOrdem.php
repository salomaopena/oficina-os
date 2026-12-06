<?php

namespace App\Ordens;

use App\Models\OrdemServico;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as Documento;

/** Monta o PDF de uma ordem. Fica aqui para a tela e o e-mail usarem o mesmo. */
class PdfDaOrdem
{
    public static function gerar(OrdemServico $ordem): Documento
    {
        $ordem->load(['cliente.user', 'veiculo.modelo.marca', 'mecanico.user', 'mecanico.especialidade', 'apoio.user', 'apoio.especialidade', 'itens.servico']);

        return Pdf::loadView('pdf.ordem', ['ordem' => $ordem])
            ->setPaper('a4')
            // Guarda no arquivo só as letras usadas: o PDF fica muito menor.
            ->setOption('isFontSubsettingEnabled', true);
    }

    public static function nomeDoArquivo(OrdemServico $ordem): string
    {
        return "os-{$ordem->id}.pdf";
    }
}
