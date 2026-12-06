<?php

namespace App\Http\Controllers;

use App\Enums\MomentoDaFoto;
use App\Http\Requests\FotoOsRequest;
use App\Models\FotoOs;
use App\Models\OrdemServico;
use App\Ordens\FotosDaOrdem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FotoOsController extends Controller
{
    public function __construct(private FotosDaOrdem $fotos) {}

    public function store(FotoOsRequest $request, OrdemServico $ordem): RedirectResponse
    {
        $quantas = $this->fotos->guardar(
            $ordem,
            $request->file('fotos'),
            MomentoDaFoto::from($request->validated('momento')),
            $request->validated('legenda'),
            $request->user(),
        );

        return back()->with('sucesso', $quantas === 1 ? 'Foto enviada.' : "{$quantas} fotos enviadas.");
    }

    /**
     * As fotos moram fora de public/: ninguém abre pelo endereço do arquivo.
     * Passam por aqui, e aqui a Policy decide quem vê.
     */
    public function show(OrdemServico $ordem, FotoOs $foto): StreamedResponse
    {
        Gate::authorize('verFotos', $ordem);

        // Sem isto, bastaria trocar o código no endereço para ver a foto de OUTRA ordem.
        abort_unless($foto->ordem_servico_id === $ordem->id, 404);

        return Storage::disk('local')->response($foto->caminho, null, [
            'Content-Type' => 'image/jpeg',
            // A foto de um carro é privada: nenhum cache compartilhado (proxy) guarda, e o navegador
            // pergunta ao servidor a cada vez. Assim, quem saiu do sistema não revê a foto pela cache.
            'Cache-Control' => 'no-cache, private',
        ]);
    }

    public function destroy(OrdemServico $ordem, FotoOs $foto): RedirectResponse
    {
        Gate::authorize('excluirFotos', $ordem);

        abort_unless($foto->ordem_servico_id === $ordem->id, 404);

        $this->fotos->remover($ordem, $foto, request()->user());

        return back()->with('sucesso', 'Foto removida.');
    }
}
