<?php

namespace App\Http\Controllers;

use App\Enums\StatusOs;
use App\Http\Requests\FiltroOrdensRequest;
use App\Models\Mecanico;
use App\Models\OrdemServico;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** O quadro Kanban: uma coluna para cada status. */
class QuadroController extends Controller
{
    /** Ordens fechadas só acumulam: o quadro mostra apenas as mais recentes. */
    private const FECHADAS_NA_TELA = 8;

    public function __invoke(FiltroOrdensRequest $request): View
    {
        Gate::authorize('verQuadro', OrdemServico::class);

        $usuario = $request->user();
        $filtros = Arr::only($request->filtros(), ['busca', 'mecanico_id']);

        $base = function (StatusOs $status) use ($usuario, $filtros) {
            return OrdemServico::visivelPara($usuario)
                // O quadro é de trabalho: o mecânico vê o que é dele, não os próprios carros.
                ->unless($usuario->ehDaEquipe(), fn ($q) => $q->doMecanico($usuario->mecanico->id))
                ->filtrar($filtros)
                ->where('status', $status);
        };

        $colunas = collect(StatusOs::cases())->map(fn (StatusOs $status) => [
            'status' => $status,
            'total' => $base($status)->count(),
            'ordens' => $base($status)
                ->with(['cliente.user', 'veiculo.modelo.marca', 'mecanico.user', 'apoio.user'])
                ->withCount('itens')
                // Abertas: a que espera há mais tempo no topo. Fechadas: a mais recente.
                ->when(
                    $status->estaAberta(),
                    fn ($q) => $q->oldest('data_entrada')->oldest('id'),
                    fn ($q) => $q->latest('data_saida')->latest('id')->limit(self::FECHADAS_NA_TELA),
                )
                ->get(),
        ]);

        return view('quadro.index', [
            'colunas' => $colunas,
            'mecanicos' => $usuario->ehDaEquipe()
                ? Mecanico::with('user')->get()->sortBy('user.name')->pluck('user.name', 'id')
                : collect(),
        ]);
    }
}
