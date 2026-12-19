# Beemon

Monitoring včelstev pro více včelařství (multi-tenant). Váhy úlů posílají Arduina přes API, aplikace
je ukazuje v grafech, hlídá výpadky a prudké úbytky a eviduje vytočený med a ošetření. Záznamy jde
zadávat i hlasem či textem přes AI (MCP).

## Co umí

- **Včelařství a členové:** správce platformy zakládá včelařství, vlastník zve členy s rolemi
  (Vlastník, Správce, Včelař, Pozorovatel) a oprávněními po modulech.
- **Stanoviště, úly, váhy:** příjem měření z Arduina (`POST /api/v1/ingest/weight`, klíč na zařízení),
  graf úlu, porovnání úlů, přehled sezóny.
- **Hlídání:** e-mail o vahách bez signálu a o prudkém úbytku váhy (rojení, krádež).
- **Med a ošetření:** evidence ve webu, přes REST API i přes MCP server (`/mcp`).

## Technologie

Laravel 13, PHP 8.4, MariaDB, Inertia + React 19 + TypeScript + Tailwind + shadcn/ui,
Spatie Permission (teams), Sanctum, `laravel/mcp`. Lokálně Laravel Sail, nasazení přes Deployer na Webglobe.

## Lokální vývoj

Potřebuješ Docker. Vše běží v kontejnerech, na hostiteli není potřeba PHP ani Node.

```bash
make install     # první spuštění: kontejnery, závislosti, databáze s ukázkovými daty, build
make up          # další spuštění
make help        # přehled příkazů
```

Aplikace: <http://localhost:8090>, e-maily (Mailpit): <http://localhost:8026>.
Ukázkové účty (jen lokálně, po `make install` a `make fresh`):

| Účet                   | Heslo      | Role                           |
| ---------------------- | ---------- | ------------------------------ |
| `admin@beemon.test`    | `password` | super admin                    |
| `vlastnik@beemon.test` | `password` | vlastník ukázkového včelařství |

Časté příkazy: `make dev` (Vite s hot reloadem, po něm `make build`), `make check` (styl, typy,
build a testy), `make fresh` (znovu naplní databázi), `make test`.

## Dokumentace

- [Nasazení](docs/deployment.md): Deployer, Webglobe, cron, GitHub Actions
- [API pro váhy z Arduina](docs/api-ingest.md)
- [Interní API a MCP](docs/api-mcp.md)

## Licence

Zatím bez licence, všechna práva vyhrazena. Repo je veřejné jen pro čtení.
