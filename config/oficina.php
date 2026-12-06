<?php

/*
 * Os dados da oficina que aparecem nos documentos. Cada instalação
 * muda os seus no arquivo .env, sem mexer no código.
 */
return [
    'nome' => env('OFICINA_NOME', 'Oficina OS'),
    'documento' => env('OFICINA_CNPJ', '00.000.000/0001-00'),
    'endereco' => env('OFICINA_ENDERECO', 'Rua das Ferramentas, 100 - Centro'),
    'telefone' => env('OFICINA_TELEFONE', '(11) 0000-0000'),
    'email' => env('OFICINA_EMAIL', 'contato@oficina.test'),
];
