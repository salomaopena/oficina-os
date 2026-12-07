<?php

namespace App\Http\Controllers;

use App\Auditoria\Trilha;
use App\Models\Cliente;
use App\Privacidade\DadosDoTitular;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** O que a administração faz quando o CLIENTE pede os dados dele, ou pede que sejam apagados. */
class ClienteDadosController extends Controller
{
    public function exportar(Cliente $cliente, DadosDoTitular $dados): StreamedResponse
    {
        // Entregar dado pessoal também é uma ação que se registra: quem exportou, de quem, quando.
        Trilha::registrar('exportado', 'cliente', $cliente->id);

        return response()->streamDownload(
            fn () => print json_encode($dados->exportar($cliente->user), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            "dados-do-cliente-{$cliente->id}-".now()->format('Y-m-d').'.json',
            ['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'no-store'],
        );
    }

    public function anonimizar(Request $request, Cliente $cliente, DadosDoTitular $dados): RedirectResponse
    {
        // Não tem volta: a pessoa que clica digita a palavra, em vez de só confirmar com um clique.
        $request->validate(['confirmacao' => ['required', 'in:ANONIMIZAR']], ['confirmacao.in' => 'Digite ANONIMIZAR, em letras maiúsculas, para confirmar.']);

        $dados->anonimizar($cliente);

        return redirect()->route('clientes.show', $cliente)->with('sucesso', 'Os dados pessoais deste cliente foram anonimizados.');
    }
}
