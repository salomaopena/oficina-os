<!DOCTYPE html>
<html lang="pt-BR">
<x-cabeca titulo="Link inválido" :privada="true" />
<body class="bg-body-tertiary">
    <main class="d-flex flex-column justify-content-center align-items-center text-center min-vh-100 p-4">
        <i class="fa-solid fa-link-slash display-1 text-warning mb-3"></i>
        <h1 class="h3">Este link não funciona mais</h1>
        <p class="text-body-secondary" style="max-width: 420px">
            Ele pode ter vencido, ter sido copiado com uma letra a menos ou ter sido substituído por um orçamento mais novo.
            Peça outro à oficina pelo telefone <strong>{{ config('oficina.telefone') }}</strong>.
        </p>
    </main>
</body>
</html>
