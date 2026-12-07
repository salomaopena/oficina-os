<?php

namespace App\Http\Controllers;

use App\Support\Telefone;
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
            'aviso_whatsapp' => ['nullable', 'boolean'],
            'lembretes_revisao' => ['nullable', 'boolean'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ], attributes: ['name' => 'nome', 'endereco' => 'endereço', 'avatar' => 'foto']);

        $quer = $request->boolean('aviso_whatsapp');

        // Aceitar sem um celular válido não faz sentido: avisa em vez de gravar um "sim" que nunca funcionaria.
        if ($quer && Telefone::paraWhatsApp($dados['telefone'] ?? null) === null) {
            return back()->withInput()->withErrors(['telefone' => 'Para receber avisos no WhatsApp, informe um celular com DDD.']);
        }

        unset($dados['avatar'], $dados['aviso_whatsapp'], $dados['lembretes_revisao']);
        $antigo = null;

        if ($request->hasFile('avatar')) {
            $antigo = $usuario->avatar;
            $dados['avatar'] = $request->file('avatar')->store('avatares', 'public');
        }

        $usuario->update($dados);

        // O consentimento não é "fillable": só esta tela o grava, e só para quem marcou a caixa.
        // Já tinha aceitado e continua aceitando? Mantém a data original (a prova de quando foi).
        // O mesmo vale para os lembretes de revisão, que são um consentimento separado (e não dependem do telefone).
        $usuario->forceFill([
            'aviso_whatsapp_em' => $quer ? ($usuario->aviso_whatsapp_em ?? now()) : null,
            'lembretes_revisao_em' => $request->boolean('lembretes_revisao') ? ($usuario->lembretes_revisao_em ?? now()) : null,
        ])->save();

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
