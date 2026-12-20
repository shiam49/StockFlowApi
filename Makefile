# Shortcuts for the Docker Compose commands in the README. Every command
# runs in Docker; only make and Docker are needed on your machine.
#
#     make            list the commands
#     make setup      first start: .env check, build, install, migrate
#     make quality    code style, PHPStan and all tests (as in CI)

.DEFAULT_GOAL := help

COMPOSE := docker compose
RUN     := $(COMPOSE) run --rm app
# Code checks run with Xdebug off: faster, and no "could not connect to
# debugging client" warnings when XDEBUG_MODE=debug is set in .env.
QA      := $(COMPOSE) run --rm -e XDEBUG_MODE=off app

##@ Project

.PHONY: help
help: ## List the commands
	@awk 'BEGIN {FS = ":.*## "} /^##@/ {printf "\n%s\n", substr($$0, 5)} /^[a-z-]+:.*## / {printf "  make %-18s %s\n", $$1, $$2}' $(MAKEFILE_LIST)

.PHONY: setup
setup: .env ## First start: check .env, build, start, install, migrate
	@grep -Eq '^JWT_SECRET=.{32,}' .env || { echo "Set JWT_SECRET in .env (at least 32 characters), e.g. to: $$(openssl rand -base64 32)"; exit 1; }
	$(COMPOSE) up -d --build
	$(RUN) composer install
	$(RUN) php bin/console migrations:migrate --no-interaction
	@echo "Ready: http://localhost:8080/v1/health"

.env:
	cp .env.example .env
	@echo "Created .env from .env.example. Set JWT_SECRET in it, then run make setup again."
	@exit 1

.PHONY: up
up: ## Start the containers
	$(COMPOSE) up -d

.PHONY: down
down: ## Stop and remove the containers (the database volume stays)
	$(COMPOSE) down

.PHONY: build
build: ## Rebuild the PHP image (after a Dockerfile change)
	$(COMPOSE) up -d --build

.PHONY: ps
ps: ## Show the containers and their health
	$(COMPOSE) ps

.PHONY: logs
logs: ## Follow the logs of all containers
	$(COMPOSE) logs -f

.PHONY: shell
shell: ## Open a shell in the app container
	$(RUN) sh

.PHONY: install
install: ## Install the Composer dependencies
	$(RUN) composer install

##@ Database

.PHONY: migrate
migrate: ## Run the database migrations
	$(RUN) php bin/console migrations:migrate --no-interaction

.PHONY: migrations-diff
migrations-diff: ## Compare the mapping with the database (expect "No changes detected")
	$(RUN) php bin/console migrations:diff

.PHONY: create-admin
create-admin: ## Create an admin user: make admin EMAIL=you@example.com
	@test -n "$(EMAIL)" || { echo "Usage: make admin EMAIL=you@example.com"; exit 1; }
	$(RUN) php bin/console users:create-admin $(EMAIL)

##@ Code quality

.PHONY: test
test: ## Run all tests (needs MySQL and Redis, started automatically)
	$(QA) composer test

.PHONY: test-unit
test-unit: ## Run the unit tests (no database)
	$(QA) composer test:unit

.PHONY: test-integration
test-integration: ## Run the integration tests
	$(QA) composer test:integration

.PHONY: phpstan
phpstan: ## Static analysis (PHPStan, level max)
	$(QA) composer analyse

.PHONY: cs
cs: ## Check the code style (shows the changes, changes nothing)
	$(QA) composer cs-check

.PHONY: cs-fix
cs-fix: ## Fix the code style
	$(QA) composer cs-fix

.PHONY: quality
quality: ## Code style, PHPStan and all tests, as in CI
	$(QA) composer quality

##@ Tools

.PHONY: swagger-ui
swagger-ui: ## Start Swagger UI for docs/openapi.yaml on http://localhost:8081
	$(COMPOSE) --profile docs up -d swagger-ui
