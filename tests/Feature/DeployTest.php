<?php

/*
| Os arquivos de deploy não rodam aqui, mas alguns erros de digitação custam um sábado de trabalho.
| Estes testes conferem o que NUNCA pode faltar neles.
*/
function arquivoDeDeploy(string $nome): string
{
    return file_get_contents(base_path("deploy/{$nome}"));
}

it('o nginx serve só a pasta public e esconde arquivos de ponto (.env, .git)', function () {
    $nginx = arquivoDeDeploy('nginx.conf');

    expect($nginx)->toMatch('#root\s+\S+/public;#')
        ->and($nginx)->toContain('deny all')
        ->and($nginx)->toContain('fastcgi_param HTTPS');
});

it('o deploy para no primeiro erro e confere o servidor antes de migrar', function () {
    $script = arquivoDeDeploy('deploy.sh');

    expect($script)->toContain('set -euo pipefail')
        ->and(strpos($script, 'oficina:verificar'))->toBeLessThan(strpos($script, 'migrate --force'))
        ->and(strpos($script, 'migrate --force'))->toBeLessThan(strpos($script, 'ln -sfn'))
        ->and($script)->toContain('composer install --no-dev');
});

it('o cron chama o agendador a cada minuto e a fila volta sozinha se cair', function () {
    expect(arquivoDeDeploy('crontab.txt'))->toContain('* * * * *')->toContain('schedule:run')
        ->and(arquivoDeDeploy('oficina-fila.service'))->toContain('Restart=always')->toContain('queue:work');
});

it('o modelo de .env de produção nasce seguro', function () {
    $env = file_get_contents(base_path('.env.production.example'));

    expect($env)->toContain('APP_ENV=production')
        ->and($env)->toContain('APP_DEBUG=false')
        ->and($env)->toContain('SESSION_SECURE_COOKIE=true')
        ->and($env)->not->toContain('MAIL_MAILER=log')
        ->and($env)->not->toMatch('/^DB_USERNAME=root/m');
});
