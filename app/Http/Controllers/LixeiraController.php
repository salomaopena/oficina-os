<?php

namespace App\Http\Controllers;

use App\Enums\CodigoPerfil;
use App\Enums\ItemLixeira;
use App\Models\Perfil;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LixeiraController extends Controller
{
    // O Laravel converte o texto do endereço no enum. Valor desconhecido = 404.
    public function index(ItemLixeira $tipo = ItemLixeira::Usuarios): View
    {
        $itens = $tipo->classe()::onlyTrashed()
            ->with($tipo->relacoes())
            ->latest('deleted_at')
            ->paginate(10);

        return view('lixeira.index', compact('tipo', 'itens'));
    }

    public function restaurar(ItemLixeira $tipo, string $codigo): RedirectResponse
    {
        // O endereço leva o código cifrado do item, não o número.
        $id = $tipo->classe()::numeroDoCodigo($codigo);
        abort_if($id === null, 404);

        $item = $tipo->classe()::onlyTrashed()->with($tipo->relacoes())->findOrFail($id);

        if ($impedimento = $tipo->impedimento($item)) {
            return back()->with('erro', $impedimento);
        }

        DB::transaction(function () use ($tipo, $item) {
            $item->restore();

            // Ao excluir um mecânico tiramos o perfil: ao restaurar, devolvemos.
            if ($tipo === ItemLixeira::Mecanicos) {
                $item->user->perfis()->syncWithoutDetaching([
                    Perfil::where('codigo', CodigoPerfil::Mecanico)->value('id') => ['inicio' => today(), 'fim' => null],
                ]);
            }
        });

        return back()->with('sucesso', "{$tipo->nomeDe($item)}: restaurado.");
    }
}
