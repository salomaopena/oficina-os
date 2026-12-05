<?php

namespace App\Http\Controllers;

use App\Enums\StatusOs;
use App\Models\OrdemServico;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        // Os números respeitam o que cada pessoa pode ver.
        $ordens = fn () => OrdemServico::visivelPara($request->user());

        return view('dashboard', [
            'totalOrdens' => $ordens()->count(),
            'pendentes' => $ordens()->where('status', StatusOs::Pendente)->count(),
            'emAndamento' => $ordens()->where('status', StatusOs::EmAndamento)->count(),
            'faturamento' => $ordens()->where('status', StatusOs::Concluida)->sum('total'),
        ]);
    }
}
