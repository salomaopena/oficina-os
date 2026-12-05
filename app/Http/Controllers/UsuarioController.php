<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index', [
            'usuarios' => User::with('perfis')->orderBy('name')->get(),
        ]);
    }
}
