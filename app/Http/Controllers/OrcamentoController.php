<?php

namespace App\Http\Controllers;

use App\Models\OrdemServico;
use App\Ordens\Orcamentos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** O lado da oficina: enviar o orçamento para o cliente aprovar. */
class OrcamentoController extends Controller
{
    public function __construct(private Orcamentos $orcamentos) {}

    public function __invoke(OrdemServico $ordem): RedirectResponse
    {
        Gate::authorize('enviarOrcamento', $ordem);

        $this->orcamentos->enviar($ordem, request()->user());

        return back()->with('sucesso', 'Orçamento enviado ao cliente por e-mail. O link também está na ordem, para você copiar.');
    }
}
