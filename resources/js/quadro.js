// O quadro Kanban. A tela só pede a mudança: quem decide é o servidor.
import { Modal, Toast } from 'bootstrap';
import Sortable from 'sortablejs';

const quadro = document.querySelector('[data-quadro]');
const token = document.querySelector('meta[name="csrf-token"]').content;
const colunas = [...quadro.querySelectorAll('[data-coluna]')];

const coluna = (status) => colunas.find((lista) => lista.dataset.coluna === status);
const destinosDe = (cartao) => (cartao.dataset.destinos ?? '').split(',');

/** Pinta as colunas que aceitam o cartão que está na mão. */
function destacar(cartao) {
    quadro.classList.add('arrastando');
    colunas.forEach((lista) => {
        const aceita = lista === cartao.parentElement || destinosDe(cartao).includes(lista.dataset.coluna);

        lista.parentElement.classList.toggle('aceita', aceita);
    });
}

function limparDestaque() {
    quadro.classList.remove('arrastando');
    colunas.forEach((lista) => lista.parentElement.classList.remove('aceita'));
}

function contar(status, diferenca) {
    const contador = quadro.querySelector(`[data-contador="${status}"]`);

    contador.textContent = Number(contador.textContent) + diferenca;
}

function avisar(mensagem, cor) {
    const aviso = document.createElement('div');

    aviso.className = `toast text-bg-${cor} border-0`;
    aviso.setAttribute('role', 'status');
    aviso.innerHTML = '<div class="d-flex"><div class="toast-body"></div>'
        + '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fechar"></button></div>';
    // textContent: a mensagem entra como texto, nunca como HTML.
    aviso.querySelector('.toast-body').textContent = mensagem;

    document.querySelector('[data-avisos]').append(aviso);
    aviso.addEventListener('hidden.bs.toast', () => aviso.remove());
    new Toast(aviso, { delay: 5000 }).show();
}

/** Abre a janela do motivo. Devolve o texto, ou null se a pessoa desistir. */
function pedirMotivo() {
    const janela = document.getElementById('modal-motivo');
    const formulario = janela.querySelector('form');
    const campo = janela.querySelector('textarea');
    const modal = Modal.getOrCreateInstance(janela);

    campo.value = '';
    campo.classList.remove('is-invalid');

    return new Promise((resolver) => {
        let motivo = null;

        const enviar = (evento) => {
            evento.preventDefault();

            if (!campo.value.trim()) {
                campo.classList.add('is-invalid');
                return;
            }

            motivo = campo.value.trim();
            modal.hide();
        };

        formulario.addEventListener('submit', enviar);
        janela.addEventListener('shown.bs.modal', () => campo.focus(), { once: true });
        janela.addEventListener('hidden.bs.modal', () => {
            formulario.removeEventListener('submit', enviar);
            resolver(motivo);
        }, { once: true });

        modal.show();
    });
}

function mensagemDeErro(resposta, dados) {
    if (resposta.status === 403) {
        return 'Você não tem permissão para mudar esta ordem.';
    }

    // 401: não está mais logado. 419: o token do formulário venceu.
    if (resposta.status === 401 || resposta.status === 419) {
        return 'Sua sessão expirou. Atualize a página.';
    }

    return dados.message ?? 'Não foi possível mudar o status.';
}

/**
 * O cartão já está na coluna nova (a tela responde na hora).
 * Se o servidor disser não, "desfazer" devolve para o lugar antigo.
 */
async function mudarStatus(cartao, de, para, desfazer) {
    let observacao = null;

    if (para === 'cancelada') {
        observacao = await pedirMotivo();

        if (observacao === null) {
            desfazer();
            return;
        }
    }

    if (para === 'concluida' && !window.confirm(`Concluir a OS ${cartao.dataset.numero}? Depois disso ela não muda mais.`)) {
        desfazer();
        return;
    }

    cartao.classList.add('salvando');

    try {
        const resposta = await fetch(cartao.dataset.url, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({ status: para, observacao }),
        });
        const dados = await resposta.json().catch(() => ({}));

        if (!resposta.ok) {
            throw new Error(mensagemDeErro(resposta, dados));
        }

        contar(de, -1);
        contar(para, 1);
        // O servidor devolve o cartão redesenhado, já com as novas opções.
        cartao.outerHTML = dados.cartao;
        avisar(dados.message, 'success');
    } catch (erro) {
        desfazer();
        cartao.classList.remove('salvando');
        avisar(erro instanceof TypeError ? 'Sem conexão com o servidor.' : erro.message, 'danger');
    }
}

let vizinho = null;

colunas.forEach((lista) => {
    Sortable.create(lista, {
        group: {
            name: 'ordens',
            put: (destino, origem, cartao) => destinosDe(cartao).includes(destino.el.dataset.coluna),
        },
        draggable: '[data-destinos]',
        filter: '.dropdown, .salvando',
        preventOnFilter: false,
        sort: false,
        animation: 150,
        forceFallback: true, // o mesmo comportamento em todos os navegadores
        fallbackTolerance: 5, // um clique tremido continua sendo um clique
        delay: 200,
        delayOnTouchOnly: true, // no celular, segure o cartão; assim dá para rolar a tela
        onStart: ({ item }) => {
            vizinho = item.nextElementSibling;
            destacar(item);
        },
        onEnd: ({ item, from, to }) => {
            limparDestaque();

            if (from !== to) {
                const proximo = vizinho;

                mudarStatus(item, from.dataset.coluna, to.dataset.coluna, () => from.insertBefore(item, proximo));
            }
        },
    });
});

// O menu "Mover" de cada cartão faz o mesmo que arrastar.
quadro.addEventListener('click', (evento) => {
    const botao = evento.target.closest('[data-mover]');

    if (!botao) {
        return;
    }

    const cartao = botao.closest('[data-cartao]');
    const origem = cartao.parentElement;
    const proximo = cartao.nextElementSibling;

    coluna(botao.dataset.mover).querySelector('.quadro-vazio').after(cartao);
    mudarStatus(cartao, origem.dataset.coluna, botao.dataset.mover, () => origem.insertBefore(cartao, proximo));
});
