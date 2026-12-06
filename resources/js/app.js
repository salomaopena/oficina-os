import 'bootstrap';
import '@fortawesome/fontawesome-free/css/all.min.css';
import './modais';
import './busca-cliente';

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

// Select dependente: ao escolher a marca, busca os modelos dela no servidor.
document.querySelectorAll('select[data-modelos-de]').forEach((modelos) => {
    const marcas = document.getElementById(modelos.dataset.modelosDe);
    const vazio = modelos.options[0].text;

    marcas.addEventListener('change', async () => {
        const marcaId = marcas.value;

        modelos.replaceChildren(new Option(vazio, ''));

        if (!marcaId) {
            return;
        }

        modelos.disabled = true;

        try {
            const url = modelos.dataset.url.replace('__MARCA__', marcaId);
            const resposta = await fetch(url, { headers: { Accept: 'application/json' } });

            if (!resposta.ok) {
                throw new Error(`Erro ${resposta.status}`);
            }

            const lista = await resposta.json();

            // Se a marca mudou enquanto esperávamos, esta resposta já não serve.
            if (marcas.value === marcaId) {
                lista.forEach((modelo) => modelos.add(new Option(modelo.nome, modelo.id)));
            }
        } catch (erro) {
            console.error(erro);
            window.alert('Não foi possível carregar os modelos. Atualize a página e tente de novo.');
        } finally {
            modelos.disabled = false;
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
