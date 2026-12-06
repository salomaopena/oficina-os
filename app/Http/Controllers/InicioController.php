<?php

namespace App\Http\Controllers;

use App\Enums\TipoServico;
use App\Models\Servico;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** O mesmo endereço, duas caras: o painel para quem entrou, a página pública para o visitante. */
class InicioController extends Controller
{
    public function __invoke(Request $request, DashboardController $painel): View
    {
        if ($request->user()) {
            return $painel($request);
        }

        return view('publico.inicio', [
            // Só o nome dos serviços: preço e estoque não são para o público.
            'servicos' => Servico::where('tipo', TipoServico::Servico)
                ->where('ativo', true)
                ->orderBy('nome')
                ->limit(8)
                ->pluck('nome'),
        ]);
    }
}
