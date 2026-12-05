<?php

namespace App\Http\Controllers;

use App\Support\OrdensDeExemplo;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $ordens = OrdensDeExemplo::todas();

        return view('dashboard', [
            'totalOrdens' => $ordens->count(),
            'pendentes' => $ordens->where('status', 'pendente')->count(),
            'emAndamento' => $ordens->where('status', 'em_andamento')->count(),
            'faturamento' => $ordens->where('status', 'concluido')->sum('total'),
        ]);
    }
}
