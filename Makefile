# Beemon – pomocné příkazy pro lokální vývoj (Laravel Sail + MariaDB)
# Použití: make help

SAIL    = ./vendor/bin/sail
ARTISAN = $(SAIL) artisan
PINT    = $(SAIL) bin pint
APP_URL = http://localhost:8090

.DEFAULT_GOAL = help
.PHONY: help install up down restart bash logs url fresh migrate dev-stop art composer pnpm build dev types lint lint-fix test check mail sync-roles check-devices check-weight-drops

help: ## Vypíše seznam příkazů
	@grep -E '^[a-zA-Z0-9_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}{printf "\033[32m%-16s\033[0m %s\n", $$1, $$2}'

## —— Docker ——————————————————————————————————————————————————————————
up: ## Spustí kontejnery (aplikace, MariaDB, Mailpit)
	@$(SAIL) up -d
	@echo "Aplikace: $(APP_URL)   Mailpit: http://localhost:8026"

down: ## Zastaví kontejnery
	@$(SAIL) down

restart: down up ## Restartuje kontejnery

bash: ## Shell v aplikačním kontejneru
	@$(SAIL) shell

logs: ## Sleduje logy kontejnerů
	@$(SAIL) logs -f

url: ## Vypíše adresy a přihlašovací údaje ukázkových dat
	@echo "Aplikace:  $(APP_URL)"
	@echo "Mailpit:   http://localhost:8026"
	@echo "Super admin:  admin@beemon.test / password"
	@echo "Vlastník:     vlastnik@beemon.test / password"

## —— První spuštění a databáze ————————————————————————————————————————
install: up ## První instalace: závislosti, klíč, databáze s ukázkovými daty, build frontendu
	@$(SAIL) composer install
	@$(ARTISAN) key:generate --no-interaction
	@$(ARTISAN) migrate:fresh --seed --force
	@$(SAIL) pnpm install
	@$(SAIL) pnpm build
	@$(MAKE) --no-print-directory url

fresh: ## Smaže databázi a znovu ji naplní ukázkovými daty
	@$(ARTISAN) migrate:fresh --seed --force

migrate: ## Spustí migrace
	@$(ARTISAN) migrate

## —— Nástroje ————————————————————————————————————————————————————————
art: ## Artisan, např. make art c="route:list"
	@$(ARTISAN) $(c)

composer: ## Composer, např. make composer c="require vendor/balicek"
	@$(SAIL) composer $(c)

pnpm: ## pnpm v kontejneru, např. make pnpm c="add recharts"
	@$(SAIL) pnpm $(c)

## —— Frontend ———————————————————————————————————————————————————————
build: ## Sestaví frontend (stačí na prohlížení aplikace)
	@rm -f public/hot
	@$(SAIL) pnpm build

dev: ## Vite dev server s hot reloadem (Ctrl+C ukončí; pak spusť make build)
	@$(SAIL) pnpm dev

dev-stop: ## Zastaví zapomenutý Vite dev server a smaže public/hot (když stránky hledají assety na :5174)
	@$(SAIL) exec laravel.test sh -c 'pkill -f "[v]p dev" || true'
	@rm -f public/hot

types: ## Kontrola typů TypeScriptu
	@$(SAIL) pnpm types:check

## —— Kvalita ————————————————————————————————————————————————————————
test: ## Spustí testy
	@$(ARTISAN) test --compact

lint: ## Pint: jen ukáže chyby stylu
	@$(PINT) --test

lint-fix: ## Pint: opraví styl změněných souborů
	@$(PINT) --dirty

check: lint types build test ## Styl, typy, build a testy dohromady (testy stránek potřebují sestavený frontend)

## —— Aplikace ——————————————————————————————————————————————————————
sync-roles: ## Znovu nastaví oprávnění výchozích rolí ve všech včelařstvích
	@$(ARTISAN) beemon:sync-roles

check-devices: ## Ručně spustí kontrolu mlčících vah (rozešle e-maily, zkontroluj Mailpit)
	@$(ARTISAN) beemon:check-devices

check-weight-drops: ## Ručně spustí hlídání prudkého úbytku váhy
	@$(ARTISAN) beemon:check-weight-drops
