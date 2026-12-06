@props(['titulo', 'descricao' => null])
<!DOCTYPE html>
<html lang="pt-BR">
<x-cabeca :titulo="$titulo" :descricao="$descricao" />
<body class="pub">
    {{ $slot }}
</body>
</html>
