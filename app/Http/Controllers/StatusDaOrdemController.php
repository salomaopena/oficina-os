<?php

namespace App\Http\Controllers;

use App\Enums\StatusOs;
use App\Http\Requests\MudarStatusRequest;
use App\Models\OrdemServico;
use App\Ordens\MudarStatus;
use Illuminate\Http\RedirectResponse;

class StatusDaOrdemController extends Controller
{
    public function __invoke(MudarStatusRequest $request, OrdemServico $ordem, MudarStatus $mudarStatus): RedirectResponse
    {
        $novo = $request->enum('status', StatusOs::class);

        $mudarStatus($ordem, $novo, $request->user(), $request->validated('observacao'));

        return redirect()
            ->route('ordens.show', $ordem)
            ->with('sucesso', "OS {$ordem->id}: {$novo->rotulo()}.");
    }
}
