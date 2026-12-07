<?php

namespace App\Http\Controllers;

use App\Models\Avaliacao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** O lado da oficina: o que os clientes disseram. */
class AvaliacaoController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'nota' => ['nullable', 'integer', 'between:1,5'],
            'comentario' => ['nullable', 'boolean'],
        ]);

        $avaliacoes = Avaliacao::query()
            ->whereHas('ordemServico')
            ->with(['ordemServico.cliente.user', 'ordemServico.veiculo.modelo.marca', 'ordemServico.mecanico.user'])
            ->when($filtros['nota'] ?? null, fn ($q, $nota) => $q->where('nota', $nota))
            ->when($filtros['comentario'] ?? false, fn ($q) => $q->whereNotNull('comentario'))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // O resumo olha TODAS as avaliações, não só a página nem o filtro.
        $todas = Avaliacao::whereHas('ordemServico');
        $distribuicao = (clone $todas)->toBase()->selectRaw('nota, count(*) as total')->groupBy('nota')->pluck('total', 'nota');

        return view('avaliacoes.index', [
            'avaliacoes' => $avaliacoes,
            'total' => (int) $distribuicao->sum(),
            'media' => (clone $todas)->avg('nota'),
            'distribuicao' => $distribuicao,
            'porMecanico' => $this->porMecanico(),
            'filtros' => $filtros,
        ]);
    }

    /** A média de cada responsável, SEMPRE com a quantidade: média de uma avaliação só não diz nada. */
    private function porMecanico()
    {
        return DB::table('avaliacoes')
            ->join('ordens_servico', 'ordens_servico.id', '=', 'avaliacoes.ordem_servico_id')
            ->join('mecanicos', 'mecanicos.id', '=', 'ordens_servico.mecanico_id')
            ->join('users', 'users.id', '=', 'mecanicos.user_id')
            ->whereNull('ordens_servico.deleted_at')
            ->groupBy('mecanicos.id', 'users.name')
            ->selectRaw('users.name as nome, count(*) as total, avg(avaliacoes.nota) as media')
            ->orderByDesc('media')
            ->orderByDesc('total')
            ->get();
    }
}
