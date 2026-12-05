<x-layout-visitante titulo="Entre na sua conta">
    <form method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror" autocomplete="username" autofocus>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Senha</label>
            <div class="input-group has-validation">
                <input type="password" id="password" name="password"
                       class="form-control @error('password') is-invalid @enderror" autocomplete="current-password">
                <button type="button" class="btn btn-outline-secondary" data-mostrar-senha="password"
                        aria-label="Mostrar ou esconder a senha">
                    <i class="fa-solid fa-eye"></i>
                </button>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="lembrar" name="lembrar" value="1" @checked(old('lembrar'))>
            <label class="form-check-label" for="lembrar">Lembrar-me neste computador</label>
        </div>

        <button type="submit" class="btn btn-primary w-100">
            <i class="fa-solid fa-right-to-bracket me-1"></i> Entrar
        </button>
    </form>

    <div class="text-center mt-3">
        <a href="{{ route('password.request') }}">Esqueci minha senha</a>
    </div>
</x-layout-visitante>
