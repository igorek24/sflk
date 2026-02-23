.PHONY: help up down build migrate setup seed test docs lint clean logs shell install

## ── Help ──────────────────────────────────────────────
help: ## Show this help message
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'

## ── Docker ────────────────────────────────────────────
up: ## Start development environment
	docker compose up -d

up-dev: ## Start with phpMyAdmin
	docker compose --profile dev up -d

down: ## Stop all containers
	docker compose down

build: ## Build Docker images
	docker compose build --no-cache

restart: ## Restart all containers
	docker compose restart

logs: ## Tail container logs
	docker compose logs -f

shell: ## Open a shell in the PHP container
	docker compose exec php sh

## ── Database ──────────────────────────────────────────
migrate: ## Run database migrations
	docker compose exec php php vendor/bin/phinx migrate -c phinx.php

migrate-rollback: ## Rollback last migration
	docker compose exec php php vendor/bin/phinx rollback -c phinx.php

setup: ## Create the initial admin user (interactive)
	docker compose exec php php bin/console.php app:setup

seed: setup ## Alias for setup (backward compat)

db-import: ## Import schema.sql directly
	docker compose exec -T mysql mysql -ushortener -pshortener_pass shortener < resources/schema/schema.sql

## ── Application ───────────────────────────────────────
install: ## Install dependencies
	composer install

test: ## Run PHPUnit tests
	docker compose exec php php vendor/bin/phpunit

cleanup: ## Run cleanup command
	docker compose exec php php bin/console.php app:cleanup

docs: ## Generate OpenAPI documentation
	docker compose exec php php bin/console.php app:generate-docs

## ── Production ────────────────────────────────────────
prod-up: ## Start production environment
	docker compose -f docker-compose.prod.yml up -d

prod-down: ## Stop production environment
	docker compose -f docker-compose.prod.yml down

prod-build: ## Build production images
	docker compose -f docker-compose.prod.yml build --no-cache

## ── Docker Swarm ──────────────────────────────────────
swarm-deploy: ## Deploy to Docker Swarm
	docker stack deploy -c docker-stack.yml shortener

swarm-remove: ## Remove from Docker Swarm
	docker stack rm shortener

## ── Utilities ─────────────────────────────────────────
clean: ## Clean temporary files
	rm -rf tmp/twig/* .phpunit.cache

app-logs: ## Tail application logs
	tail -f storage/logs/app*.log

graylog-test: ## Send test GELF message
	docker compose exec php php -r "\
		require 'vendor/autoload.php'; \
		\$$publisher = new Gelf\Publisher(new Gelf\Transport\UdpTransport(getenv('GRAYLOG_HOST'), (int)getenv('GRAYLOG_PORT'))); \
		\$$msg = new Gelf\Message(); \
		\$$msg->setShortMessage('Test message from URL Shortener'); \
		\$$msg->setFacility(getenv('GRAYLOG_FACILITY') ?: 'shortener'); \
		\$$publisher->publish(\$$msg); \
		echo 'Test GELF message sent\n';"
