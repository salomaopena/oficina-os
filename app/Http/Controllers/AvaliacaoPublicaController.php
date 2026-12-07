<?php

namespace App\Http\Controllers;

use App\Enums\StatusOs;
use App\Http\Requests\AvaliacaoRequest;
use App\Models\OrdemServico;
use App\Ordens\Avaliacoes;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * O lado do cliente, SEM login: o link assinado é a única credencial.
 * Mostramos o mínimo (primeiro nome e o carro) e nada de valores nem de bastidores.
 */
class AvaliacaoPublicaController extends Controller
{
    public function __construct(private Avaliacoes $avaliacoes) {}

    /** Só LÊ: abrir o link nunca grava nada. */
    public function mostrar(OrdemServico $ordem): View
    {
        $ordem->load(['cliente.user', 'veiculo.modelo.marca', 'avaliacao']);

        return view('avaliacoes.mostrar', [
            'ordem' => $ordem,
            'avaliacao' => $ordem->avaliacao,
            'concluida' => $ordem->status === StatusOs::Concluida,
            'acao' => $this->avaliacoes->linkDaResposta($ordem),
        ]);
    }

    public function responder(AvaliacaoRequest $request, OrdemServico $ordem): RedirectResponse
    {
        $this->avaliacoes->registrar($ordem, $request->integer('nota'), $request->validated('comentario'));

        return redirect($this->avaliacoes->link($ordem))->with('sucesso', 'Obrigado pela sua avaliação!');
    }
}
