<?php

namespace App\Http\Controllers;

use App\Enums\StatusOs;
use App\Http\Requests\MudarStatusRequest;
use App\Models\OrdemServico;
use App\Ordens\MudarStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class StatusDaOrdemController extends Controller
{
    public function __invoke(MudarStatusRequest $request, OrdemServico $ordem, MudarStatus $mudarStatus): RedirectResponse|JsonResponse
    {
        $novo = $request->enum('status', StatusOs::class);

        $mudarStatus($ordem, $novo, $request->user(), $request->validated('observacao'));

        $mensagem = "OS {$ordem->id}: {$novo->rotulo()}.";

        // O quadro pede JSON e recebe o cartão já redesenhado.
        if ($request->expectsJson()) {
            $atualizada = $ordem->fresh(['cliente.user', 'veiculo.modelo.marca', 'mecanico.user', 'apoio.user'])
                ->loadCount('itens');

            return response()->json([
                'message' => $mensagem,
                'cartao' => view('quadro._cartao', ['ordem' => $atualizada])->render(),
            ]);
        }

        return redirect()->route('ordens.show', $ordem)->with('sucesso', $mensagem);
    }
}
