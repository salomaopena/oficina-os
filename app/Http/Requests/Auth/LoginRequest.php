<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /** Nomes que aparecem nas mensagens de erro. */
    public function attributes(): array
    {
        return ['email' => 'e-mail', 'password' => 'senha'];
    }

    public function autenticar(): void
    {
        $this->garantirQueNaoEstaBloqueado();

        $credenciais = [
            ...$this->only('email', 'password'),
            'ativo' => true, // usuário desativado não entra
        ];

        if (! Auth::attempt($credenciais, $this->boolean('lembrar'))) {
            RateLimiter::hit($this->chaveDeTentativas());

            // Mensagem genérica: não revela se o e-mail existe.
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($this->chaveDeTentativas());
    }

    /** Depois de 5 erros seguidos, é preciso esperar. */
    private function garantirQueNaoEstaBloqueado(): void
    {
        if (! RateLimiter::tooManyAttempts($this->chaveDeTentativas(), 5)) {
            return;
        }

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($this->chaveDeTentativas())]),
        ]);
    }

    private function chaveDeTentativas(): string
    {
        return Str::lower($this->string('email')).'|'.$this->ip();
    }
}
