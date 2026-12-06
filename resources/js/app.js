import 'bootstrap';
import '@fortawesome/fontawesome-free/css/all.min.css';
import './modais';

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
