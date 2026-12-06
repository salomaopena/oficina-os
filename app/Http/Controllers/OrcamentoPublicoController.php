<?php

namespace App\Http\Controllers;

use App\Enums\DecisaoDoOrcamento;
use App\Http\Requests\RespostaDoOrcamentoRequest;
use App\Models\Orcamento;
use App\Ordens\Orcamentos;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * O lado do cliente, SEM login. Cuidado redobrado: o link é a única credencial,
 * então mostramos o mínimo e conferimos tudo de novo na hora de gravar.
 */
class OrcamentoPublicoController extends Controller
{
    public function __construct(private Orcamentos $orcamentos) {}

    /** Só LÊ. Um programa que abre o link (antivírus, prévia do WhatsApp) não pode aprovar nada. */
    public function mostrar(Orcamento $orcamento): View
    {
        $orcamento->load(['ordemServico.itens.servico', 'ordemServico.veiculo.modelo.marca', 'ordemServico.cliente.user']);

        return view('orcamentos.mostrar', [
            'orcamento' => $orcamento,
            'ordem' => $orcamento->ordemServico,
            'situacao' => $orcamento->situacao(),
        ])->with('titulo', 'Orçamento');
    }

    public function responder(RespostaDoOrcamentoRequest $request, Orcamento $orcamento): RedirectResponse
    {
        $decisao = DecisaoDoOrcamento::from($request->validated('decisao'));

        $this->orcamentos->responder($orcamento, $decisao, $request->validated('motivo'), $request->ip());

        return redirect($orcamento->link())->with('sucesso', $decisao === DecisaoDoOrcamento::Aprovado
            ? 'Orçamento aprovado. Obrigado! A oficina já foi avisada.'
            : 'Orçamento recusado. A oficina foi avisada.');
    }
}
