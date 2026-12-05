<?php

namespace App\Http\Controllers;

use App\Support\OrdensDeExemplo;
use Illuminate\View\View;

class OrdemServicoController extends Controller
{
    public function index(): View
    {
        return view('ordens.index', [
            'ordens' => OrdensDeExemplo::todas(),
        ]);
    }

    public function show(int $numero): View
    {
        $ordem = OrdensDeExemplo::encontrar($numero);

        abort_if($ordem === null, 404);

        return view('ordens.show', compact('ordem'));
    }
}
