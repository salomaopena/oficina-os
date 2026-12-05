<?php

namespace App\Http\Controllers;

use App\Enums\StatusOs;
use App\Models\OrdemServico;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard', [
            'totalOrdens' => OrdemServico::count(),
            'pendentes' => OrdemServico::where('status', StatusOs::Pendente)->count(),
            'emAndamento' => OrdemServico::where('status', StatusOs::EmAndamento)->count(),
            'faturamento' => OrdemServico::where('status', StatusOs::Concluida)->sum('total'),
        ]);
    }
}
