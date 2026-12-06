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
    // Quantos dias o cliente tem para responder ao orçamento pelo link.
    'orcamento_dias' => (int) env('OFICINA_ORCAMENTO_DIAS', 7),

    // Ligado: a ordem só começa depois que o cliente aprovou o orçamento. Desligado: o orçamento é só um aviso.
    'exigir_aprovacao' => (bool) env('OFICINA_EXIGIR_APROVACAO', false),

    // Aviso por WhatsApp (só para quem aceitou, em Meu perfil).
    // "log": simula, escrevendo no log. "http": envia de verdade para o provedor.
    'whatsapp' => [
        'driver' => env('OFICINA_WHATSAPP_DRIVER', 'log'),
        'url' => env('OFICINA_WHATSAPP_URL', ''),
        'token' => env('OFICINA_WHATSAPP_TOKEN', ''),
    ],

    'horario' => env('OFICINA_HORARIO', 'Segunda a sexta, das 8h às 18h · Sábado, das 8h às 12h'),
];
