.PHONY: help up down logs shell migrate seed test install fix lint psalm

help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'

up: ## Start the Docker containers
	docker compose up -d

down: ## Stop the Docker containers
	docker compose down

logs: ## Show Docker logs
	docker compose logs -f

shell: ## Open a shell in the PHP container
	docker compose exec php sh

install: ## Install PHP dependencies
	docker compose exec php composer install

migrate: ## Run database migrations
	docker compose exec php php database/seeders/migrate.php

seed: ## Run database seeders
	docker compose exec php php database/seeders/seed.php

reset: ## Reset database (drop all tables and re-migrate)
	docker compose exec php php database/seeders/reset.php

test: ## Run tests
	docker compose exec php vendor/bin/pest

test-unit: ## Run unit tests only
	docker compose exec php vendor/bin/pest tests/Unit

test-feature: ## Run feature tests only  
	docker compose exec php vendor/bin/pest tests/Feature

fix: ## Fix code style issues
	docker compose exec php vendor/bin/php-cs-fixer fix

lint: ## Check code style (dry run)
	docker compose exec php vendor/bin/php-cs-fixer fix --dry-run --diff

psalm: ## Run static analysis
	docker compose exec php vendor/bin/psalm

serve: ## Serve the API locally (without Docker)
	composer serve

build: ## Build Docker images
	docker compose build

rebuild: ## Rebuild Docker images from scratch
	docker compose build --no-cache

clean: ## Clean up Docker resources
	docker compose down -v
	docker system prune -f

status: ## Show Docker container status
	docker compose ps

db: ## Connect to database
	docker compose exec db mysql -u widerruf -pchangeme widerruf