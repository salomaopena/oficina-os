<?php

namespace App\Http\Controllers;

use App\Models\OrdemServico;
use App\Ordens\PdfDaOrdem;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class OrdemPdfController extends Controller
{
    public function __invoke(OrdemServico $ordem): Response
    {
        // Quem pode ver a ordem pode imprimi-la. A mesma regra, a mesma Policy.
        Gate::authorize('view', $ordem);

        // stream() abre no navegador; de lá se imprime ou se salva.
        return PdfDaOrdem::gerar($ordem)->stream(PdfDaOrdem::nomeDoArquivo($ordem));
    }
}
