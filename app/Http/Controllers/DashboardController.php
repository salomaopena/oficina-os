<?php

namespace App\Http\Controllers;

use App\Enums\CodigoPerfil;
use App\Enums\Permissao;
use App\Enums\StatusOs;
use App\Models\OrdemServico;
use App\Models\User;
use App\Relatorios\ContasAReceber;
use App\Relatorios\Indicadores;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $usuario = $request->user();

        // Os números respeitam o que cada pessoa pode ver.
        $ordens = fn () => OrdemServico::visivelPara($usuario);

        return view('dashboard', [
            'totalOrdens' => $ordens()->count(),
            'pendentes' => $ordens()->where('status', StatusOs::Pendente)->count(),
            'emAndamento' => $ordens()->where('status', StatusOs::EmAndamento)->count(),
            'faturamento' => $ordens()->where('status', StatusOs::Concluida)->sum('total'),
            'aReceber' => $usuario->pode(Permissao::ReceberVer) ? (new ContasAReceber)->resumo()['total'] : null,
            // Os gráficos são da equipe; o de dinheiro, só do administrador.
            'porStatus' => $usuario->ehDaEquipe() ? Indicadores::ordensPorStatus($usuario) : null,
            'porMes' => $usuario->can('ver-faturamento') ? Indicadores::faturamentoPorMes() : null,
            // Cada bloco só aparece para quem tem o perfil. Quem tem os dois vê os dois.
            'fila' => $this->filaDoMecanico($usuario),
            'meusCarros' => $this->ordensDoCliente($usuario),
        ]);
    }

    /** Trabalho a fazer, o mais antigo primeiro. null = não é mecânico. */
    private function filaDoMecanico(User $usuario): ?Collection
    {
        if (! $usuario->temPerfil(CodigoPerfil::Mecanico) || ! $usuario->mecanico) {
            return null;
        }

        // Responsável ou apoio: o trabalho é dele nos dois casos.
        return OrdemServico::doMecanico($usuario->mecanico->id)
            ->abertas()
            ->with(['veiculo.modelo.marca', 'cliente.user'])
            ->oldest('data_entrada')
            ->oldest('id')
            ->get();
    }

    /** As ordens mais recentes dos carros da pessoa. null = não é cliente. */
    private function ordensDoCliente(User $usuario): ?Collection
    {
        if (! $usuario->temPerfil(CodigoPerfil::Cliente) || ! $usuario->cliente) {
            return null;
        }

        return $usuario->cliente->ordens()
            ->with('veiculo.modelo.marca')
            ->latest('data_entrada')
            ->latest('id')
            ->limit(5)
            ->get();
    }
}
