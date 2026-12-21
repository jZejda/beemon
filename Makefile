# Beemon – pomocné příkazy pro lokální vývoj (Laravel Sail + MariaDB)
# Použití: make help

SAIL    = ./vendor/bin/sail
ARTISAN = $(SAIL) artisan
PINT    = $(SAIL) bin pint
APP_URL = http://localhost:8090

.DEFAULT_GOAL = help
.PHONY: openapi help deploy deploy-tag deploy-rollback deploy-releases deploy-status deploy-logs deploy-config admin-create install up down restart bash logs url fresh migrate dev-stop art composer pnpm build dev types lint lint-fix phpstan front front-fix test check mail sync-roles check-devices check-weight-drops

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
install: ## První instalace: závislosti, klíč, databáze s ukázkovými daty, build frontendu
	@test -f .env || cp .env.example .env
	@$(MAKE) --no-print-directory up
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
phpstan: ## PHPStan (statická analýza PHP)
	@$(SAIL) composer types:check

front: ## Lint a formát frontendu (oxlint/oxfmt přes vp check)
	@$(SAIL) pnpm check

front-fix: ## Opraví formát frontendu a markdownu
	@$(SAIL) pnpm check:fix

openapi: ## Vygeneruje docs/openapi.json z kódu
	@$(ARTISAN) scramble:export

test: ## Spustí testy
	@$(ARTISAN) test --compact

lint: ## Pint: jen ukáže chyby stylu
	@$(PINT) --test

lint-fix: ## Pint: opraví styl změněných souborů
	@$(PINT) --dirty

check: lint phpstan front types build test ## Úplná kontrola jako v CI: styl, PHPStan, frontend, typy, build, testy

## —— Aplikace ——————————————————————————————————————————————————————
sync-roles: ## Znovu nastaví oprávnění výchozích rolí ve všech včelařstvích
	@$(ARTISAN) beemon:sync-roles

check-devices: ## Ručně spustí kontrolu mlčících vah (rozešle e-maily, zkontroluj Mailpit)
	@$(ARTISAN) beemon:check-devices

check-weight-drops: ## Ručně spustí hlídání prudkého úbytku váhy
	@$(ARTISAN) beemon:check-weight-drops

## —— Nasazení (Deployer, viz docs/deployment.md) ———————————————————————
DEP = ./vendor/bin/dep

deploy: ## Nasadí větev main, např. make deploy s=prod
	@$(DEP) deploy $(s)

deploy-tag: ## Nasadí tag, např. make deploy-tag s=prod t=v1.0.0
	@$(DEP) deploy $(s) --tag=$(t)

deploy-rollback: ## Vrátí předchozí release, např. make deploy-rollback s=prod
	@$(DEP) rollback $(s)

deploy-releases: ## Vypíše releasy na serveru, např. make deploy-releases s=prod
	@$(DEP) releases $(s)

deploy-status: ## Ukáže nasazenou revizi, např. make deploy-status s=prod
	@$(DEP) app:version $(s)

deploy-logs: ## Sleduje aplikační log na serveru, např. make deploy-logs s=prod
	@$(DEP) logs:app $(s)

deploy-config: ## Nahraje .deploy/<s>/.env na server (jen když tam není), např. make deploy-config s=prod
	@$(DEP) config:upload $(s)

admin-create: ## Založí super admina na serveru, např. make admin-create s=prod email=jmeno@example.com
	@$(DEP) admin:create $(s) -o email=$(email)
