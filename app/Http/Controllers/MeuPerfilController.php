<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Cada um cuida dos próprios dados. Não há {id} na rota: é sempre quem está logado. */
class MeuPerfilController extends Controller
{
    public function edit(Request $request): View
    {
        return view('meu-perfil.edit', ['usuario' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $usuario = $request->user();

        // E-mail, perfis e "ativo" ficam de fora de propósito: só o administrador muda.
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'telefone' => ['nullable', 'string', 'max:20'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ], attributes: ['name' => 'nome', 'endereco' => 'endereço', 'avatar' => 'foto']);

        unset($dados['avatar']);
        $antigo = null;

        if ($request->hasFile('avatar')) {
            $antigo = $usuario->avatar;
            $dados['avatar'] = $request->file('avatar')->store('avatares', 'public');
        }

        $usuario->update($dados);

        if ($antigo) {
            Storage::disk('public')->delete($antigo);
        }

        return back()->with('sucesso', 'Dados atualizados.');
    }

    public function senha(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            // current_password: confere se a pessoa sabe a senha atual.
            'senha_atual' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], attributes: ['senha_atual' => 'senha atual', 'password' => 'nova senha']);

        $request->user()->update(['password' => $dados['password']]);

        // Derruba as outras sessões (outro computador, celular) e mantém esta.
        $request->session()->regenerate();
        $request->user()->encerrarSessoes(manter: $request->session()->getId());

        return back()->with('sucesso', 'Senha alterada.');
    }
}
