import { Modal } from 'bootstrap';

// O botão que abre a janela diz para onde enviar, com que método, título e valores.
function preparar(janela, botao, { manterValores = false } = {}) {
    const formulario = janela.querySelector('form');
    const { acao, metodo = 'POST', titulo, valores } = botao.dataset;

    // Sem data-acao, a janela já veio pronta do servidor.
    if (!acao) {
        return;
    }

    formulario.action = acao;
    formulario.elements._acao.value = acao;
    formulario.elements._method.value = metodo;
    formulario.elements._method.disabled = metodo === 'POST';
    janela.querySelector('.modal-title').textContent = titulo;

    if (manterValores) {
        return;
    }

    Object.entries(JSON.parse(valores)).forEach(([nome, valor]) => {
        formulario.elements[nome].value = valor ?? '';
    });

    // Os erros eram do registro anterior.
    formulario.querySelectorAll('.is-invalid').forEach((campo) => campo.classList.remove('is-invalid'));
    formulario.querySelector('.alert')?.remove();
}

document.querySelectorAll('.modal').forEach((janela) => {
    janela.addEventListener('show.bs.modal', (evento) => {
        if (evento.relatedTarget) {
            preparar(janela, evento.relatedTarget);
        }
    });

    // Abriu, já pode digitar.
    janela.addEventListener('shown.bs.modal', () => {
        janela.querySelector('.modal-body :is(input:not([type="hidden"]), select, textarea)')?.focus();
    });
});

// A validação falhou: a janela volta aberta, com o que foi digitado e os erros.
document.querySelectorAll('.modal[data-abrir]').forEach((janela) => {
    // Só aceitamos um endereço que já esteja em algum botão desta página.
    const botao = [...document.querySelectorAll(`[data-bs-target="#${janela.id}"]`)]
        .find((candidato) => candidato.dataset.acao === janela.dataset.abrir);

    if (botao) {
        preparar(janela, botao, { manterValores: true });
    }

    Modal.getOrCreateInstance(janela).show();
});
