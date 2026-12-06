<?php

namespace App\Http\Controllers;

use App\Enums\FormaPagamento;
use App\Http\Requests\PagamentoRequest;
use App\Models\OrdemServico;
use App\Models\Pagamento;
use App\Ordens\Pagamentos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class PagamentoController extends Controller
{
    public function __construct(private Pagamentos $pagamentos) {}

    public function store(PagamentoRequest $request, OrdemServico $ordem): RedirectResponse
    {
        $this->pagamentos->registrar(
            $ordem,
            (float) $request->validated('valor'),
            $request->enum('forma', FormaPagamento::class),
            Carbon::parse($request->validated('pago_em')),
            $request->user(),
            $request->validated('observacao'),
        );

        return back()->with('sucesso', 'Pagamento registrado.');
    }

    public function destroy(OrdemServico $ordem, Pagamento $pagamento): RedirectResponse
    {
        Gate::authorize('estornar', $ordem);

        // Sem isto, bastaria trocar o número no endereço para estornar o pagamento de OUTRA ordem.
        abort_unless($pagamento->ordem_servico_id === $ordem->id, 404);

        $this->pagamentos->estornar($ordem, $pagamento, request()->user());

        return back()->with('sucesso', 'Pagamento estornado.');
    }
}
