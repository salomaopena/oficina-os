<?php

namespace App\Http\Controllers;

use App\Auditoria\Trilha;
use App\Privacidade\DadosDoTitular;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** "Baixar meus dados": cada pessoa recebe a própria cópia. Sem {id}: é sempre quem está logado. */
class MeusDadosController extends Controller
{
    public function exportar(Request $request, DadosDoTitular $dados): StreamedResponse
    {
        $usuario = $request->user();

        Trilha::registrar('exportado', 'usuario', $usuario->id);

        return response()->streamDownload(
            fn () => print json_encode($dados->exportar($usuario), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'meus-dados-'.now()->format('Y-m-d').'.json',
            ['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'no-store'],
        );
    }
}
