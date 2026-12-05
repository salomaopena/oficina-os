<x-layout-visitante titulo="Recuperar a senha">
    <p class="text-body-secondary">Informe o seu e-mail. Enviaremos um link para criar uma nova senha.</p>

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror" autofocus>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100">
            <i class="fa-solid fa-paper-plane me-1"></i> Enviar link
        </button>
    </form>

    <div class="text-center mt-3">
        <a href="{{ route('login') }}">Voltar ao login</a>
    </div>
</x-layout-visitante>
