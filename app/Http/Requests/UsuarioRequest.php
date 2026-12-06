<?php

namespace App\Http\Requests;

use App\Enums\CodigoPerfil;
use App\Models\Perfil;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => Str::squish($this->input('name'))]);
        }

        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }

        $this->merge(['ativo' => $this->boolean('ativo')]);
    }

    public function rules(): array
    {
        $usuario = $this->route('usuario');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($usuario)],
            'telefone' => ['nullable', 'string', 'max:20'],
            'endereco' => ['nullable', 'string', 'max:255'],
            // Obrigatória para quem é novo; na edição, em branco mantém a atual.
            'password' => [$usuario ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'ativo' => ['boolean'],
            'perfis' => ['required', 'array'],
            'perfis.*' => ['integer', 'exists:perfis,id'],
        ];
    }

    /** Regras que dependem de quem está logado: ninguém se tranca do lado de fora. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->user()->is($this->route('usuario'))) {
                    return;
                }

                if (! $this->boolean('ativo')) {
                    $validator->errors()->add('ativo', 'Você não pode desativar a própria conta.');
                }

                $admin = Perfil::where('codigo', CodigoPerfil::Admin)->value('id');

                if (! in_array($admin, (array) $this->input('perfis'))) {
                    $validator->errors()->add('perfis', 'Você não pode tirar o próprio perfil de administrador.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nome', 'email' => 'e-mail', 'endereco' => 'endereço', 'password' => 'senha'];
    }
}
