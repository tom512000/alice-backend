.PHONY: help up down build install start stop restart logs clean db-create db-migrate db-fixtures jwt cache permissions test

help: ## Affiche cette aide
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'

# Docker commands
up: ## Démarre les conteneurs Docker
	docker-compose up -d

down: ## Arrête les conteneurs Docker
	docker-compose down

build: ## Construit les images Docker
	docker-compose build --no-cache

start: up ## Alias pour up.000000


stop: down ## Alias pour down

restart: down up ## Redémarre les conteneurs

logs: ## Affiche les logs des conteneurs
	docker-compose logs -f

clean: ## Nettoie les conteneurs, volumes et images
	docker-compose down -v --remove-orphans
	docker system prune -f

# Installation
install: build up composer-install jwt db-create db-migrate db-fixtures cache permissions ## Installation complète du projet

composer-install: ## Installe les dépendances Composer
	docker-compose exec php composer install

composer-update: ## Met à jour les dépendances Composer
	docker-compose exec php composer update

# Database
db-create: ## Crée la base de données
	docker-compose exec php php bin/console doctrine:database:create --if-not-exists

db-drop: ## Supprime la base de données
	docker-compose exec php php bin/console doctrine:database:drop --force --if-exists

db-migrate: ## Exécute les migrations
	docker-compose exec php php bin/console doctrine:migrations:migrate --no-interaction

db-migration-create: ## Crée une nouvelle migration
	docker-compose exec php php bin/console make:migration

db-fixtures: ## Charge les fixtures
	docker-compose exec php php bin/console doctrine:fixtures:load --no-interaction

db-reset: db-drop db-create db-migrate db-fixtures ## Reset complet de la base de données

# JWT
jwt: ## Génère les clés JWT
	docker-compose exec php php bin/console lexik:jwt:generate-keypair --skip-if-exists
	docker-compose exec php chmod -R 755 config/jwt

# Cache
cache: ## Vide le cache
	docker-compose exec php php bin/console cache:clear
	docker-compose exec php php bin/console cache:warmup

# Permissions
permissions: ## Définit les permissions correctes
	docker-compose exec php chown -R www-data:www-data var/
	docker-compose exec php chmod -R 775 var/

# Development
shell: ## Ouvre un shell dans le conteneur PHP
	docker-compose exec php /bin/bash

db-shell: ## Ouvre un shell PostgreSQL
	docker-compose exec database psql -U alice -d alice_db

entity: ## Crée une nouvelle entité
	docker-compose exec php php bin/console make:entity

controller: ## Crée un nouveau contrôleur
	docker-compose exec php php bin/console make:controller

# Tests
test: ## Lance les tests
	docker-compose exec php php bin/phpunit

test-coverage: ## Lance les tests avec coverage
	docker-compose exec php php bin/phpunit --coverage-html var/coverage

# Quality
lint: ## Vérifie la syntaxe PHP
	docker-compose exec php php -l bin/console
	docker-compose exec php find src -name "*.php" -exec php -l {} \;

cs-fix: ## Corrige le code avec PHP CS Fixer
	docker-compose exec php vendor/bin/php-cs-fixer fix src

phpstan: ## Analyse le code avec PHPStan
	docker-compose exec php vendor/bin/phpstan analyse src

# API
api-doc: ## Affiche la documentation API
	@echo "API Documentation disponible sur: http://localhost:8080/api"

# Notifications
worker-logs: ## Affiche les logs du worker async (emails)
	docker-compose logs -f worker

send-reminders: ## Déclenche manuellement l'envoi des rappels de RDV
	docker-compose exec php php bin/console app:send-appointment-reminders

messenger-consume: ## Lance le consumer Messenger au premier plan (debug)
	docker-compose exec php php bin/console messenger:consume async -vv
