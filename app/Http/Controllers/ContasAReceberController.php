<?php

namespace App\Http\Controllers;

use App\Relatorios\ContasAReceber;
use Illuminate\View\View;

class ContasAReceberController extends Controller
{
    public function __invoke(): View
    {
        $contas = new ContasAReceber;

        return view('receber.index', [
            'contas' => $contas,
            'ordens' => $contas->ordens(),
            'resumo' => $contas->resumo(),
            'porCliente' => $contas->porCliente(),
        ]);
    }
}
