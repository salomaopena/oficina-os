@use('App\Enums\StatusOs')

@php
    $nome = config('oficina.nome');
    $telefone = config('oficina.telefone');
    $telefoneLimpo = preg_replace('/\D/', '', $telefone);
    $endereco = config('oficina.endereco');
    $passos = [
        ['fa-car-side', 'Traga o carro', 'Conte o que está acontecendo. Anotamos tudo na hora, sem papel.'],
        ['fa-magnifying-glass', 'Diagnóstico e orçamento', 'O mecânico avalia e você sabe o que será feito e quanto custa, antes de começar.'],
        ['fa-screwdriver-wrench', 'Conserto acompanhado', 'Cada etapa fica registrada. Você acompanha pelo site, quando quiser.'],
        ['fa-key', 'Retire e pague', 'Avisamos por e-mail quando o carro estiver pronto. Pague como for melhor.'],
    ];
    $diferenciais = [
        ['fa-file-invoice-dollar', 'Preço combinado antes', 'Nada de surpresa na hora de pagar: o que foi aprovado é o que é cobrado.'],
        ['fa-people-group', 'Equipe de especialistas', 'Cada serviço com o profissional que mais entende dele: freios, elétrica, suspensão.'],
        ['fa-eye', 'Você vê o andamento', 'Entre com a sua conta e acompanhe o carro, os serviços e os pagamentos.'],
    ];
    $icones = ['fa-oil-can', 'fa-gears', 'fa-car-battery', 'fa-compact-disc', 'fa-gauge-high', 'fa-wrench', 'fa-temperature-half', 'fa-bolt'];
@endphp

<x-layout-publico :titulo="'Oficina mecânica'" :descricao="$nome . ': manutenção e reparo com orçamento claro e acompanhamento do seu carro, da entrada à entrega.'">
    <header class="pub-nav" data-bs-theme="dark">
        <div class="container d-flex align-items-center gap-3">
            <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none text-white fw-bold fs-5">
                <span class="logo"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></span>
                {{ $nome }}
            </a>

            <nav class="d-none d-md-flex gap-4 ms-auto me-2" aria-label="Seções da página">
                <a href="#servicos">Serviços</a>
                <a href="#como-funciona">Como funciona</a>
                <a href="#area-do-cliente">Área do cliente</a>
                <a href="#contato">Contato</a>
            </nav>

            <div class="d-flex align-items-center gap-1 ms-auto ms-md-0">
                <button type="button" class="btn btn-icone text-white" data-alternar-tema
                        title="Tema claro ou escuro" aria-label="Alternar entre tema claro e escuro">
                    <i class="fa-solid fa-moon so-no-claro"></i>
                    <i class="fa-solid fa-sun so-no-escuro"></i>
                </button>
                <a href="{{ route('login') }}" class="btn btn-warning fw-semibold">
                    <i class="fa-solid fa-right-to-bracket me-1"></i> Entrar
                </a>
            </div>
        </div>
    </header>

    <main>
        {{-- Abertura --}}
        <section class="pub-hero" data-bs-theme="dark">
            <div class="container">
                <div class="row align-items-center g-5">
                    <div class="col-lg-7">
                        <span class="pub-selo"><i class="fa-solid fa-circle-check me-1"></i> Orçamento claro, sem surpresa</span>
                        <h1 class="pub-h1 fw-bold mt-3 mb-3">Seu carro em boas mãos, do primeiro relato à entrega.</h1>
                        <p class="lead opacity-75 mb-4">
                            Manutenção e reparo com equipe especializada. Você sabe o que será feito, quanto custa
                            e em que etapa o seu carro está, sem precisar ligar para perguntar.
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('login') }}" class="btn btn-warning btn-lg fw-semibold">
                                <i class="fa-solid fa-car me-2"></i> Acompanhar meu carro
                            </a>
                            <a href="tel:+55{{ $telefoneLimpo }}" class="btn btn-outline-light btn-lg">
                                <i class="fa-solid fa-phone me-2"></i> {{ $telefone }}
                            </a>
                        </div>
                    </div>

                    {{-- Uma ordem de exemplo: mostra o que o cliente verá depois de entrar. --}}
                    <div class="col-lg-5">
                        <div class="pub-exemplo" data-bs-theme="light" role="img"
                             aria-label="Exemplo da tela de acompanhamento de uma ordem de serviço">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <div class="small text-body-secondary">Ordem de serviço</div>
                                    <div class="h4 mb-0">OS 1024</div>
                                </div>
                                <span class="badge text-bg-primary">Em andamento</span>
                            </div>

                            <div class="d-flex align-items-center gap-3 mb-4">
                                <span class="placa">ABC1D23</span>
                                <div>
                                    <div class="fw-semibold">Honda Civic</div>
                                    <div class="small text-body-secondary">Revisão dos freios e troca de óleo</div>
                                </div>
                            </div>

                            <x-fluxo-status :status="StatusOs::EmAndamento" />

                            <div class="small text-body-secondary mt-3 mb-0 text-center">Exemplo ilustrativo</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Diferenciais --}}
        <section class="pub-secao bg-body">
            <div class="container">
                <div class="row g-4">
                    @foreach ($diferenciais as [$icone, $titulo, $texto])
                        <div class="col-md-4">
                            <div class="d-flex gap-3">
                                <span class="pub-icone"><i class="fa-solid {{ $icone }}" aria-hidden="true"></i></span>
                                <div>
                                    <h2 class="h5 mb-1">{{ $titulo }}</h2>
                                    <p class="text-body-secondary mb-0">{{ $texto }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Serviços --}}
        <section id="servicos" class="pub-secao bg-body-tertiary">
            <div class="container">
                <div class="text-center mb-5">
                    <h2 class="pub-titulo">O que fazemos</h2>
                    <p class="text-body-secondary mb-0">Alguns dos serviços mais procurados. Não achou o seu? Fale com a gente.</p>
                </div>

                <div class="row g-3 justify-content-center">
                    @forelse ($servicos as $indice => $servico)
                        <div class="col-6 col-md-4 col-lg-3">
                            <div class="card pub-servico h-100">
                                <div class="card-body d-flex flex-column align-items-start gap-3">
                                    <span class="pub-icone"><i class="fa-solid {{ $icones[$indice % count($icones)] }}" aria-hidden="true"></i></span>
                                    <span class="fw-semibold">{{ $servico }}</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-center text-body-secondary">Fale com a gente para saber dos serviços.</p>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Como funciona --}}
        <section id="como-funciona" class="pub-secao bg-body">
            <div class="container">
                <div class="text-center mb-5">
                    <h2 class="pub-titulo">Como funciona</h2>
                    <p class="text-body-secondary mb-0">Quatro passos, nenhum papel.</p>
                </div>

                <ol class="pub-passos list-unstyled row g-4 mb-0">
                    @foreach ($passos as $indice => [$icone, $titulo, $texto])
                        <li class="col-md-6 col-lg-3">
                            <div class="pub-passo">
                                <span class="pub-numero">{{ $indice + 1 }}</span>
                                <i class="fa-solid {{ $icone }} fa-lg text-warning mb-2" aria-hidden="true"></i>
                                <h3 class="h5">{{ $titulo }}</h3>
                                <p class="text-body-secondary mb-0">{{ $texto }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- Área do cliente --}}
        <section id="area-do-cliente" class="pub-secao pub-faixa" data-bs-theme="dark">
            <div class="container">
                <div class="row align-items-center g-5">
                    <div class="col-lg-6">
                        <h2 class="pub-titulo mb-3">A sua área do cliente</h2>
                        <p class="opacity-75 mb-4">
                            Já é cliente? Entre com o e-mail cadastrado e veja o seu carro sem telefonar.
                        </p>
                        <ul class="list-unstyled mb-4">
                            <li class="mb-2"><i class="fa-solid fa-check text-warning me-2"></i>Em que etapa está cada ordem de serviço</li>
                            <li class="mb-2"><i class="fa-solid fa-check text-warning me-2"></i>O que foi feito e quanto custou</li>
                            <li class="mb-2"><i class="fa-solid fa-check text-warning me-2"></i>Pagamentos registrados e o que falta</li>
                            <li><i class="fa-solid fa-check text-warning me-2"></i>Histórico de tudo o que o seu carro já fez aqui</li>
                        </ul>
                        <a href="{{ route('login') }}" class="btn btn-warning btn-lg fw-semibold">
                            <i class="fa-solid fa-right-to-bracket me-2"></i> Entrar na minha conta
                        </a>
                    </div>
                    <div class="col-lg-6">
                        <div class="row g-3">
                            @foreach ([StatusOs::Pendente, StatusOs::EmAndamento, StatusOs::Concluida] as $etapa)
                                <div class="col-sm-4">
                                    <div class="pub-etapa text-center">
                                        <i class="fa-solid {{ $etapa->icone() }} fa-2x mb-2"></i>
                                        <div class="fw-semibold">{{ $etapa->rotulo() }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <p class="small opacity-75 mt-3 mb-0">Você recebe um e-mail quando o carro estiver pronto para retirar.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Contato --}}
        <section id="contato" class="pub-secao bg-body-tertiary">
            <div class="container">
                <div class="text-center mb-5">
                    <h2 class="pub-titulo">Venha nos visitar</h2>
                </div>

                <div class="row g-3 justify-content-center">
                    <div class="col-md-6 col-lg-3">
                        <div class="card h-100 text-center"><div class="card-body">
                            <span class="pub-icone mb-3"><i class="fa-solid fa-location-dot" aria-hidden="true"></i></span>
                            <h3 class="h6">Endereço</h3>
                            <p class="mb-2">{{ $endereco }}</p>
                            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($endereco) }}" target="_blank" rel="noopener">Ver no mapa</a>
                        </div></div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="card h-100 text-center"><div class="card-body">
                            <span class="pub-icone mb-3"><i class="fa-solid fa-phone" aria-hidden="true"></i></span>
                            <h3 class="h6">Telefone</h3>
                            <p class="mb-2">{{ $telefone }}</p>
                            <a href="tel:+55{{ $telefoneLimpo }}">Ligar agora</a>
                        </div></div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="card h-100 text-center"><div class="card-body">
                            <span class="pub-icone mb-3"><i class="fa-solid fa-envelope" aria-hidden="true"></i></span>
                            <h3 class="h6">E-mail</h3>
                            <p class="mb-2 text-break">{{ config('oficina.email') }}</p>
                            <a href="mailto:{{ config('oficina.email') }}">Escrever</a>
                        </div></div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="card h-100 text-center"><div class="card-body">
                            <span class="pub-icone mb-3"><i class="fa-solid fa-clock" aria-hidden="true"></i></span>
                            <h3 class="h6">Horário</h3>
                            <p class="mb-0">{{ config('oficina.horario') }}</p>
                        </div></div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="pub-rodape" data-bs-theme="dark">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>&copy; {{ date('Y') }} {{ $nome }}</span>
            <a href="{{ route('login') }}">Área do cliente e da equipe</a>
        </div>
    </footer>

    {{-- Dados para os buscadores: o que a página já mostra, em formato que o Google entende. --}}
    {{-- A chave do JSON-LD começa com arroba: o Blade a leria como diretiva, por isso ela é montada em duas partes. --}}
    <script type="application/ld+json">
        {!! json_encode([
            '@'.'context' => 'https://schema.org',
            '@type' => 'AutoRepair',
            'name' => $nome,
            'telephone' => $telefone,
            'email' => config('oficina.email'),
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => $endereco],
            'openingHours' => config('oficina.horario'),
            'url' => url('/'),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
    </script>
</x-layout-publico>
