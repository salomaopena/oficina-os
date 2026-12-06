<?php

namespace App\Http\Controllers;

use App\Models\Perfil;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        $usuarios = User::with('perfis')
            ->busca($request->query('busca'))
            ->when($request->query('perfil'), fn (Builder $query, string $codigo) => $query->whereHas(
                'perfis', fn (Builder $q) => $q->where('codigo', $codigo)
            ))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('usuarios.index', [
            'usuarios' => $usuarios,
            'perfis' => Perfil::orderBy('nome')->get(),
        ]);
    }
}
