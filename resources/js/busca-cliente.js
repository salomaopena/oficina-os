// Caixa de pesquisa (clientes e usuários): pergunta ao servidor enquanto a pessoa digita.
document.querySelectorAll('[data-busca-cliente], [data-busca-usuario]').forEach((bloco) => {
    const escolhido = bloco.querySelector('input[type="hidden"]');
    const texto = bloco.querySelector('input[type="search"]');
    const lista = bloco.querySelector('[role="listbox"]');

    let clientes = [];
    let marcado = -1;
    let espera;
    let pedido;

    function guardar(id, codigo) {
        if (escolhido.value === id) {
            return;
        }

        escolhido.value = id;
        // O endereço dos veículos do cliente leva o código cifrado, não o número.
        escolhido.dataset.codigo = codigo ?? '';
        // Campo escondido não avisa sozinho: avisamos quem depende dele (o veículo).
        escolhido.dispatchEvent(new Event('change'));
    }

    function cancelar() {
        clearTimeout(espera);
        pedido?.abort();
    }

    function fechar() {
        lista.classList.add('d-none');
        texto.setAttribute('aria-expanded', 'false');
        texto.removeAttribute('aria-activedescendant');
        clientes = [];
        marcado = -1;
    }

    function selecionar(cliente) {
        texto.value = cliente.nome;
        texto.classList.remove('is-invalid');
        guardar(String(cliente.id), cliente.codigo);
        fechar();
    }

    function marcar(indice) {
        marcado = (indice + clientes.length) % clientes.length;

        [...lista.children].forEach((item, posicao) => {
            item.classList.toggle('active', posicao === marcado);
            item.setAttribute('aria-selected', posicao === marcado);
        });

        texto.setAttribute('aria-activedescendant', lista.children[marcado].id);
        lista.children[marcado].scrollIntoView({ block: 'nearest' });
    }

    // textContent, nunca innerHTML: o nome foi digitado por alguém.
    function linha(conteudo, classe) {
        const elemento = document.createElement('div');
        elemento.className = classe;
        elemento.textContent = conteudo;

        return elemento;
    }

    function mostrar(resultado) {
        fechar();
        clientes = resultado;

        const itens = clientes.map((cliente, posicao) => {
            const item = document.createElement('li');
            item.id = `${lista.id}-${posicao}`;
            item.className = 'list-group-item list-group-item-action';
            item.setAttribute('role', 'option');
            item.append(linha(cliente.nome, 'fw-semibold'), linha(cliente.detalhe, 'small opacity-75'));

            // "mousedown" acontece antes de o campo perder o foco e a lista sumir.
            item.addEventListener('mousedown', (evento) => {
                evento.preventDefault();
                selecionar(cliente);
            });

            return item;
        });

        if (!itens.length) {
            itens.push(linha(bloco.dataset.vazio ?? 'Nenhum cliente encontrado.', 'list-group-item text-body-secondary'));
        }

        lista.replaceChildren(...itens);
        lista.classList.remove('d-none');
        texto.setAttribute('aria-expanded', 'true');
    }

    async function pesquisar(termo) {
        pedido = new AbortController();

        try {
            const url = `${bloco.dataset.url}?${new URLSearchParams({ termo })}`;
            const resposta = await fetch(url, { headers: { Accept: 'application/json' }, signal: pedido.signal });

            if (!resposta.ok) {
                throw new Error(`Erro ${resposta.status}`);
            }

            mostrar(await resposta.json());
        } catch (erro) {
            // Cancelar um pedido antigo é normal, não é defeito.
            if (erro.name !== 'AbortError') {
                console.error(erro);
                window.alert('Não foi possível pesquisar. Atualize a página e tente de novo.');
            }
        }
    }

    texto.addEventListener('input', () => {
        cancelar();
        fechar();
        // Mexeu no texto, a escolha anterior deixa de valer.
        guardar('');

        const termo = texto.value.trim();

        if (termo.length >= 2) {
            // Espera a pessoa parar de digitar: um pedido, não um por letra.
            espera = setTimeout(() => pesquisar(termo), 300);
        }
    });

    texto.addEventListener('keydown', (evento) => {
        if (!clientes.length) {
            return;
        }

        if (evento.key === 'ArrowDown' || evento.key === 'ArrowUp') {
            evento.preventDefault();
            marcar(marcado + (evento.key === 'ArrowDown' ? 1 : -1));
        } else if (evento.key === 'Enter' && marcado >= 0) {
            evento.preventDefault();
            selecionar(clientes[marcado]);
        } else if (evento.key === 'Escape') {
            evento.preventDefault();
            fechar();
        }
    });

    texto.addEventListener('blur', () => {
        cancelar();
        fechar();
    });
});
