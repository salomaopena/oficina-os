// Os gráficos do dashboard.
import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';

// Registramos só o que usamos: o arquivo baixado fica menor.
Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

const reais = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
const curto = new Intl.NumberFormat('pt-BR', { notation: 'compact', maximumFractionDigits: 1 });

// As cores moram no CSS, onde cada tema tem as suas.
const cor = (nome) => getComputedStyle(document.documentElement).getPropertyValue(nome).trim();

/** Escreve o valor na ponta das barras escolhidas. */
const rotulos = {
    id: 'rotulos',
    afterDatasetsDraw(grafico, _args, { mostrar, formatar, deitado }) {
        const { ctx } = grafico;
        const valores = grafico.data.datasets[0].data;

        ctx.save();
        ctx.fillStyle = cor('--bs-body-color');
        ctx.font = `600 12px ${cor('--bs-body-font-family')}`;
        ctx.textAlign = deitado ? 'left' : 'center';
        ctx.textBaseline = deitado ? 'middle' : 'bottom';

        grafico.getDatasetMeta(0).data.forEach((barra, indice) => {
            if (!mostrar(indice, valores)) {
                return;
            }

            const texto = formatar(valores[indice]);
            const metade = ctx.measureText(texto).width / 2;

            // Na última coluna o texto não pode passar da borda do desenho.
            const x = deitado ? barra.x + 6 : Math.min(barra.x, grafico.width - metade);

            ctx.fillText(texto, x, barra.y - (deitado ? 0 : 4));
        });

        ctx.restore();
    },
};

/** O que muda de um gráfico para o outro. */
const tipos = {
    faturamento: {
        deitado: false,
        cores: () => cor('--grafico-serie'),
        formatar: (valor) => reais.format(valor),
        eixo: (valor) => curto.format(valor),
        // Um número em cima de cada barra vira ruído: só o maior e o mês atual.
        mostrar: (indice, valores) => indice === valores.length - 1 || valores[indice] === Math.max(...valores),
    },
    status: {
        deitado: true,
        cores: (dados) => dados.map((linha) => cor(`--grafico-${linha.status}`)),
        formatar: (valor) => String(valor),
        eixo: (valor) => valor,
        mostrar: () => true, // são só quatro
    },
};

function desenhar(tela) {
    const dados = JSON.parse(tela.dataset.dados);
    const tipo = tipos[tela.dataset.grafico];
    const eixoDosValores = {
        beginAtZero: true,
        grace: '12%', // folga para o rótulo da maior barra
        border: { display: false },
        grid: { color: cor('--bs-border-color') },
        ticks: { color: cor('--bs-secondary-color'), callback: tipo.eixo, precision: 0 },
    };
    const eixoDosNomes = {
        grid: { display: false },
        ticks: { color: cor('--bs-secondary-color') },
    };

    return new Chart(tela, {
        type: 'bar',
        data: {
            labels: dados.map((linha) => linha.rotulo),
            datasets: [{
                data: dados.map((linha) => linha.valor),
                backgroundColor: tipo.cores(dados),
                borderRadius: 4,
                maxBarThickness: 24,
            }],
        },
        options: {
            indexAxis: tipo.deitado ? 'y' : 'x',
            maintainAspectRatio: false,
            // O mouse não precisa acertar a barra: basta estar na faixa dela.
            interaction: { mode: 'index', intersect: false },
            scales: tipo.deitado
                ? { x: eixoDosValores, y: eixoDosNomes }
                : { x: eixoDosNomes, y: eixoDosValores },
            plugins: {
                tooltip: { displayColors: false, callbacks: { label: (item) => tipo.formatar(item.raw) } },
                rotulos: { mostrar: tipo.mostrar, formatar: tipo.formatar, deitado: tipo.deitado },
            },
        },
        plugins: [rotulos],
    });
}

const telas = [...document.querySelectorAll('canvas[data-grafico]')];
let graficos = [];

// A fonte precisa estar carregada antes: o canvas não redesenha sozinho.
document.fonts.ready.then(() => {
    graficos = telas.map(desenhar);
});

// Trocou o tema? Desenhamos de novo com as outras cores.
document.addEventListener('tema:mudou', () => {
    graficos.forEach((grafico) => grafico.destroy());
    graficos = telas.map(desenhar);
});
