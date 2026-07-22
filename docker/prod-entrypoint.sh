#!/bin/sh
set -e

# Entrypoint de production : attend la base, applique les migrations, chauffe le
# cache Symfony, puis lance la commande (php-fpm par défaut).
# APP_ENV=prod est fixé dans l'image.

echo "[prod-entrypoint] Attente de la base de données..."
until php bin/console dbal:run-sql "SELECT 1" >/dev/null 2>&1; do
    sleep 2
done
echo "[prod-entrypoint] Base de données prête."

echo "[prod-entrypoint] Migrations Doctrine..."
php bin/console doctrine:migrations:migrate --no-interaction --all-or-nothing

# Démo : on (re)charge les fixtures à chaque déploiement (purge + reload).
echo "[prod-entrypoint] Chargement des fixtures (démo, purge + reload)..."
php bin/console doctrine:fixtures:load --no-interaction || echo "[prod-entrypoint] WARN: fixtures non chargées (on continue)"

echo "[prod-entrypoint] Réchauffage du cache..."
php bin/console cache:clear --no-warmup
php bin/console cache:warmup

echo "[prod-entrypoint] Démarrage : $*"
exec "$@"
