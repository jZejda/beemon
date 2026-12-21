# Nasazení (Deployer 8, Webglobe)

Beemon se nasazuje stejně jako Dalin: Deployer 8, kód z lokálního gitu (`git archive`),
assety sestavené lokálně (na hostingu není Node), `.env` a `storage/` ve `shared/` na serveru.
Produkce: `https://beemon.jirizejda.cz`, alias hosta `prod`.

## 1. Jak to na serveru vypadá

```
{{deploy_path}}/
  releases/   posledních 5 releasů
  shared/     .env, storage/
  current ->  releases/N
```

Document root domény musí ukazovat na `{{deploy_path}}/current/public`.

## 2. Běžné použití

```bash
make deploy s=prod                       # větev main
make deploy-tag s=prod t=v1.0.0          # tag
make deploy-rollback s=prod              # předchozí release
make deploy-releases s=prod              # historie releasů
make deploy-status s=prod                # nasazená revize
make deploy-logs s=prod                  # tail storage/logs

./vendor/bin/dep deploy prod --plan      # jen vypíše, co by se stalo
./vendor/bin/dep deploy prod --branch=feature/neco
./vendor/bin/dep deploy prod --strategy=archive   # kód si stáhne server z GitHubu
```

Předpoklady: běží Sail (`make up`, build assetů jede v kontejneru) a pracovní kopie je čistá.
`local_archive` nasazuje jen to, co je **commitnuté**, necommitnuté změny deploy ohlásí varováním.

### Co deploy dělá

1. `assets:build`: sestaví Vite assety lokálně (`public/hot` se předtím maže)
2. `deploy:prepare`: nový release, kód, sdílené soubory
3. `deploy:vendors`: `composer install --no-dev` na serveru
4. `assets:upload`: nahraje `public/build`
5. `artisan:storage:link`, `artisan:optimize`
6. `artisan:migrate`: migrace databáze
7. `artisan:beemon:sync-roles`: doladí oprávnění výchozích rolí (nové moduly přidávají oprávnění)
8. `artisan:permission:cache-reset`
9. `deploy:publish`: přepne `current`, uklidí staré releasy

Pokud kterýkoli krok spadne, `current` zůstává na předchozí release.

## 3. První nasazení krok za krokem

### 3.1 Lokální předpoklady

- SSH klíč nahraný na server: `ssh-copy-id -i ~/.ssh/id_rsa.pub -p <port> <uživatel>@<server>`
- `make up` (Sail)

### 3.2 Host

Host `prod` je v `deploy.php` vyplněný: `ssh-731459@dw303.webglobe.com`, port `20001`,
deploy path `/home/html/multi_731459/jirizejda.cz/_sub/beemon` (stejný účet jako Dalin demo).

### 3.3 Preflight na serveru

```bash
ssh -p <port> <uživatel>@<server>
php8.4 -v                                   # musí být >= 8.4
php8.4 -m | grep -E 'intl|dom|mbstring|openssl|pdo_mysql|curl|zip|fileinfo|bcmath'
df -h .                                     # 5 releasů × vendor/ zabere místo
```

Web běží na PHP 8.5 (nastavuje se v administraci hostingu), ale příkazová řádka na serveru
nabízí nejvýš 8.4, proto deploy (composer, artisan) používá `php8.4`. Aplikace proto musí
fungovat na obou verzích.

Composer si Deployer umí stáhnout sám, git na serveru není potřeba (`local_archive`).

### 3.4 Databáze

V administraci Webglobe vytvoř databázi MariaDB a uživatele. Poznamenej host
(`db.dwNNN.webglobe.com`), název, uživatele a heslo, patří do `.env`.

### 3.5 Produkční `.env`

```bash
mkdir -p .deploy/prod
cp .env.production.example .deploy/prod/.env     # .deploy je v .gitignore, repo je veřejné
```

Doplň hodnoty:

- `APP_KEY`: `./vendor/bin/sail artisan key:generate --show`
- `DB_*` z kroku 3.4
- `MAIL_*`: SMTP (upozornění, pozvánky a reset hesla bez pošty nepůjdou)
- `BEEMON_CRON_KEY`: `openssl rand -hex 24`

Nahraj na server (existující soubor nepřepíše):

```bash
make deploy-config s=prod
```

### 3.6 První deploy

```bash
./vendor/bin/dep deploy prod --plan      # kontrola
make deploy s=prod
```

### 3.7 Document root

Webglobe: **Služby → Hosting → Multihosting → „Hlavní adresář domény“** pro `beemon.jirizejda.cz`.
Pole má pevný prefix `/home/html/<účet>/`, piš jen zbytek, například
`jirizejda.cz/_sub/beemon/current/public`. Vkládání celé absolutní cesty adresář zavede do
release a skončí to 403.

Rychlá alternativa bez zásahu v administraci: symlink v deploy path, `ln -sfn current/public public`,
pokud docroot míří na `<deploy path>/public`.

HTTPS certifikát a DNS jsou na straně hostingu, v `.env` musí být `APP_URL=https://…` a
`SESSION_SECURE_COOKIE=true`.

### 3.8 První super admin

```bash
make admin-create s=prod email=jmeno@example.com
```

Příkaz vypíše odkaz pro nastavení hesla (platí 60 minut), funguje i bez nastavené pošty.
Pak se přihlas, ve „Správě včelařství“ založ včelařství a jeho vlastníka.

### 3.9 Cron (plánovač přes HTTP)

Cron na Webglobe umí volat jen adresy. V administraci hostingu nastav požadavek na:

```
https://beemon.jirizejda.cz/api/cron/<BEEMON_CRON_KEY>
```

Co nejčastěji, ideálně **každou minutu**. Plánovač spouští kontrolu mlčících vah (hodinově)
a hlídání úbytku váhy (každých 15 minut). Úlohy se spustí jen v minutách, které jim sedí
(např. `:00`, `:15`, `:30`, `:45`), proto cron, který se volá jednou za pět minut od `:00`, je
v pořádku, ale volání v „odjinud“ posunutých minutách (`:07`, `:22`) by 15minutovou úlohu nikdy
nezachytilo. Bez nastaveného `BEEMON_CRON_KEY` endpoint odpovídá 404.

### 3.10 Kontrolní seznam

- [ ] `https://beemon.jirizejda.cz/up` vrací 200
- [ ] přihlášení funguje, `/register` vrací 404
- [ ] `POST /api/v1/ingest/weight` bez klíče vrací 401 (ověření, že API běží)
- [ ] `GET /mcp` vrací 405 (je POST-only)
- [ ] `make deploy-logs s=prod` bez chyb
- [ ] reset hesla pošle e-mail (pošta funguje)
- [ ] `/api/cron/<klíč>` vrací 200, špatný klíč 404
- [ ] `make deploy-status s=prod` ukazuje očekávanou revizi

### 3.11 První měření z Arduina

Ve včelařství založ stanoviště, úl a v detailu úlu váhu (zobrazí se API klíč, jen jednou).
Arduino posílá `POST https://beemon.jirizejda.cz/api/v1/ingest/weight`, popis v
[api-ingest.md](api-ingest.md). Zápis přes AI (MCP a REST): [api-mcp.md](api-mcp.md).

## 4. GitHub Actions

Dva workflow v `.github/workflows/`:

- **CI** (`ci.yml`): při push do `main` a u každého pull requestu. Pint, PHPStan, `pnpm check`,
  TypeScript, testy na MariaDB. Stejné příkazy lokálně: `make check`.
- **Deploy** (`deploy.yml`): jen ručně (Actions → Deploy → Run workflow, vybereš větev nebo tag).
  Používá prostředí `production`.

### Příprava nasazování z GitHubu

1. Vygeneruj samostatný klíč jen pro nasazování:
   `ssh-keygen -t ed25519 -f beemon_deploy -N "" -C "github-actions beemon"`
2. Veřejnou část nahraj na server: `ssh-copy-id -i beemon_deploy.pub -p <port> <uživatel>@<server>`
3. V repu: **Settings → Environments → New environment** `production`; zapni _Required reviewers_,
   ať se nenasazuje bez potvrzení.
4. V prostředí `production` přidej secrets:
    - `DEPLOY_SSH_KEY`: obsah soukromého klíče `beemon_deploy`
    - `DEPLOY_KNOWN_HOSTS`: výstup `ssh-keyscan -p <port> <server>`
5. Soukromý klíč pak smaž z disku a nikam ho neukládej.

## 5. Řešení potíží

**`Host 'prod' má v deploy.php nevyplněnou hodnotu TODO`**
Doplň server, uživatele a cestu v `deploy.php` (krok 3.2).

**`Chybí …/shared/.env`**
`make deploy-config s=prod`, nebo soubor vytvoř ručně na serveru.

**`deploy locked`**
Předchozí běh spadl tvrdě: `./vendor/bin/dep deploy:unlock prod`.

**`sail: command not found` nebo build assetů spadne**
Neběží Sail, `make up`. S Node 24 lokálně lze nastavit `BEEMON_NPM_BUILD="pnpm build"`.

**Composer padá na paměť**
`deploy.php` posílá `COMPOSER_MEMORY_LIMIT=-1`. Když to nestačí, je limit vynucený hostingem.

**`Class "…" not found` při `deploy:vendors`**
Produkční kód závisí na balíčku z `require-dev` (`composer install --no-dev` ho nenainstaluje).
Přesuň ho do `require` a commitni. U Dalinu to potkalo `laravel/mcp`.

**Deploy proběhne, ale web ukazuje starou release nebo výpis `releases/ shared/ current/`**
Document root míří jinam než na `current/public`, viz 3.7. Po změně počítej s pár minutami
propagace (403, pak 200).

**500 po nasazení**
`make deploy-logs s=prod`. Nejčastěji chybí hodnota v `.env`, nebo nejsou práva na `storage/`.
Po úpravě `.env` na serveru spusť `./vendor/bin/dep artisan:optimize prod`.

**E-maily o mlčících vahách nebo úbytku nechodí**
Zkontroluj, že cron volá `/api/cron/<klíč>` a vrací 200, a že `MAIL_*` v `.env` je správně.
Ručně přes `./vendor/bin/dep ssh prod` a tam `php8.4 artisan beemon:check-devices`.

**Po přidání nového modulu uživatelé nemají nová oprávnění**
Deploy spouští `beemon:sync-roles` sám. Ručně: `./vendor/bin/dep artisan:beemon:sync-roles prod`.
Pozor: příkaz nastaví oprávnění výchozích rolí podle kódu, takže přepíše případné ruční úpravy rolí.
