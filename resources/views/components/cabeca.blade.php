@props(['titulo'])

{{-- O <head> de todas as páginas do sistema. --}}
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- O JavaScript lê o token daqui. Uma página de erro pode não ter sessão. --}}
    @if (request()->hasSession())
        <meta name="csrf-token" content="{{ csrf_token() }}">
    @endif
    <title>{{ $titulo }} - {{ config('app.name') }}</title>

    {{-- Antes do CSS, para a página não "piscar" no tema errado. --}}
    <script>
        document.documentElement.dataset.bsTheme = localStorage.getItem('tema')
            ?? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    </script>

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
