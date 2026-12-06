import 'bootstrap';
import '@fortawesome/fontawesome-free/css/all.min.css';
import './modais';
import './busca-cliente';
import '@fontsource-variable/inter';

// O código do quadro e o dos gráficos só são baixados nas páginas que usam.
if (document.querySelector('[data-quadro]')) {
    import('./quadro');
}

if (document.querySelector('[data-grafico]')) {
    import('./graficos');
}

// Troca entre o tema claro e o escuro e guarda a escolha neste navegador.
document.querySelectorAll('[data-alternar-tema]').forEach((botao) => {
    botao.addEventListener('click', () => {
        const raiz = document.documentElement;
        const tema = raiz.dataset.bsTheme === 'dark' ? 'light' : 'dark';

        raiz.dataset.bsTheme = tema;
        localStorage.setItem('tema', tema);
        // Quem desenha com JavaScript precisa saber que as cores mudaram.
        document.dispatchEvent(new CustomEvent('tema:mudou'));
    });
});

// Botões de imprimir.
document.querySelectorAll('[data-imprimir]').forEach((botao) => {
    botao.addEventListener('click', () => window.print());
});

// O papel é branco: imprime no tema claro e depois devolve o que estava.
let temaAntesDeImprimir = null;

window.addEventListener('beforeprint', () => {
    temaAntesDeImprimir = document.documentElement.dataset.bsTheme;
    document.documentElement.dataset.bsTheme = 'light';
});

window.addEventListener('afterprint', () => {
    document.documentElement.dataset.bsTheme = temaAntesDeImprimir;
});

// Botão do "olho": mostra ou esconde a senha do campo indicado.
document.querySelectorAll('[data-mostrar-senha]').forEach((botao) => {
    botao.addEventListener('click', () => {
        const campo = document.getElementById(botao.dataset.mostrarSenha);
        const mostrar = campo.type === 'password';

        campo.type = mostrar ? 'text' : 'password';
        botao.querySelector('i').classList.toggle('fa-eye', !mostrar);
        botao.querySelector('i').classList.toggle('fa-eye-slash', mostrar);
    });
});

// Formulários perigosos pedem confirmação antes de enviar.
document.querySelectorAll('form[data-confirmar]').forEach((formulario) => {
    formulario.addEventListener('submit', (evento) => {
        if (!window.confirm(formulario.dataset.confirmar)) {
            evento.preventDefault();
        }
    });
});

// Select dependente: ao escolher o "pai" (marca, cliente), busca os "filhos" no servidor.
document.querySelectorAll('select[data-depende-de]').forEach((filho) => {
    const pai = document.getElementById(filho.dataset.dependeDe);
    const vazio = filho.options[0].text;

    pai.addEventListener('change', async () => {
        const paiId = pai.value;
        // O endereço leva o código cifrado, não o número: ele vem da opção escolhida (ou do campo escondido).
        const codigo = pai.selectedOptions?.[0]?.dataset.codigo ?? pai.dataset.codigo ?? paiId;

        filho.replaceChildren(new Option(vazio, ''));

        if (!paiId) {
            return;
        }

        filho.disabled = true;

        try {
            const url = filho.dataset.url.replace('__ID__', codigo);
            const resposta = await fetch(url, { headers: { Accept: 'application/json' } });

            if (!resposta.ok) {
                throw new Error(`Erro ${resposta.status}`);
            }

            const lista = await resposta.json();

            // Se a escolha mudou enquanto esperávamos, esta resposta já não serve.
            if (pai.value === paiId) {
                lista.forEach((item) => filho.add(new Option(item.nome, filho.dataset.valor === 'codigo' ? item.codigo : item.id)));
            }
        } catch (erro) {
            console.error(erro);
            window.alert('Não foi possível carregar a lista. Atualize a página e tente de novo.');
        } finally {
            filho.disabled = false;
        }
    });
});

// Mostra um campo só quando outro tem um valor específico (ex.: estoque só para peça).
document.querySelectorAll('[data-mostrar-quando]').forEach((bloco) => {
    const controle = document.getElementById(bloco.dataset.mostrarQuando);
    const atualizar = () => bloco.classList.toggle('d-none', controle.value !== bloco.dataset.valor);

    controle.addEventListener('change', atualizar);
    atualizar();
});

// Botão "Copiar": leva o texto de um campo para a área de transferência.
document.addEventListener('click', async (evento) => {
    const botao = evento.target.closest('[data-copiar]');

    if (!botao) {
        return;
    }

    const campo = document.querySelector(botao.dataset.copiar);

    try {
        await navigator.clipboard.writeText(campo.value);
    } catch {
        campo.select(); // sem permissão para copiar sozinho: deixa o texto marcado
        return;
    }

    const original = botao.innerHTML;
    botao.textContent = 'Copiado!';
    setTimeout(() => (botao.innerHTML = original), 1800);
});
