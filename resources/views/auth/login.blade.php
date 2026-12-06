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

    @if (config('oficina.demo'))
        {{-- Só no servidor de demonstração: contas de teste, com dados inventados. --}}
        <div class="alert alert-info mt-3 mb-0 small" role="note">
            <strong><i class="fa-solid fa-flask me-1"></i> Ambiente de demonstração</strong>
            <div>Senha de todas as contas: <code>password</code></div>
            <ul class="mb-0 ps-3">
                <li><code>admin@oficina.test</code> · Administrador</li>
                <li><code>atendente@oficina.test</code> · Atendente</li>
                <li><code>mecanico@oficina.test</code> · Mecânico</li>
                <li><code>cliente@oficina.test</code> · Cliente</li>
            </ul>
            <div class="mt-1">Os dados são zerados toda madrugada.</div>
        </div>
    @endif

    <div class="text-center mt-3">
        <a href="{{ route('password.request') }}">Esqueci minha senha</a>
    </div>
</x-layout-visitante>
