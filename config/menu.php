<?php

// Menu lateral do painel.
// No módulo 4 ele passa a vir do banco, de acordo com o perfil do usuário.
return [
    ['rotulo' => 'Dashboard', 'icone' => 'fa-gauge-high', 'rota' => 'dashboard', 'ativo' => 'dashboard'],
    ['rotulo' => 'Ordens de serviço', 'icone' => 'fa-clipboard-list', 'rota' => 'ordens.index', 'ativo' => 'ordens.*'],
    ['rotulo' => 'Sobre', 'icone' => 'fa-circle-info', 'rota' => 'sobre', 'ativo' => 'sobre'],
];
