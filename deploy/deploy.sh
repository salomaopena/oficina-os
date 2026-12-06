#!/usr/bin/env bash
# Publica uma versão nova. Uso (no servidor, como o usuário "deploy"):  ./deploy/deploy.sh [tag]
#
# Cada versão vai para a sua pasta em releases/; "current" é um atalho que aponta para a versão no ar.
# Trocar o atalho é instantâneo, e voltar atrás é apontar o atalho para a pasta anterior.
set -euo pipefail

RAIZ=/var/www/oficina
REPO=${REPO:?Defina REPO=endereço-do-repositório-git}
VERSAO=${1:-main}
DESTINO="$RAIZ/releases/$(date +%Y%m%d-%H%M%S)"

echo "==> Baixando $VERSAO"
git clone --quiet --depth 1 --branch "$VERSAO" "$REPO" "$DESTINO"
cd "$DESTINO"

echo "==> Ligando o que não muda entre versões (.env e storage)"
ln -s "$RAIZ/shared/.env" .env
rm -rf storage
ln -s "$RAIZ/shared/storage" storage

echo "==> Instalando dependências e compilando os arquivos"
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --silent
npm run build
rm -rf node_modules

php artisan storage:link --quiet

echo "==> Conferindo se o servidor está pronto"
# Servidor de demonstração: VERIFICAR_OPCOES=--demo ./deploy/deploy.sh
php artisan oficina:verificar ${VERIFICAR_OPCOES:-}

echo "==> Banco e caches"
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

echo "==> Colocando no ar"
ln -sfn "$DESTINO" "$RAIZ/current"
sudo systemctl reload php8.3-fpm
sudo systemctl restart oficina-fila

echo "==> Guardando só as 5 versões mais recentes"
ls -1dt "$RAIZ"/releases/* | tail -n +6 | xargs -r rm -rf

echo "Pronto: $(basename "$DESTINO")"
