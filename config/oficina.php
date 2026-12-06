<?php

/*
 * Os dados da oficina que aparecem nos documentos. Cada instalação
 * muda os seus no arquivo .env, sem mexer no código.
 */
return [
    // Servidor de demonstração: mostra as contas de teste no login e é zerado toda madrugada.
    // NUNCA ligue em um servidor com dados de verdade.
    'demo' => (bool) env('OFICINA_DEMO', false),

    // Percentual da mão de obra que o mecânico recebe. Combine com a oficina e ajuste no .env.
    'comissao' => (float) env('OFICINA_COMISSAO', 30),

    'nome' => env('OFICINA_NOME', 'Oficina OS'),
    'documento' => env('OFICINA_CNPJ', '00.000.000/0001-00'),
    'endereco' => env('OFICINA_ENDERECO', 'Rua das Ferramentas, 100 - Centro'),
    'telefone' => env('OFICINA_TELEFONE', '(11) 0000-0000'),
    'email' => env('OFICINA_EMAIL', 'contato@oficina.test'),
    'horario' => env('OFICINA_HORARIO', 'Segunda a sexta, das 8h às 18h · Sábado, das 8h às 12h'),
];
