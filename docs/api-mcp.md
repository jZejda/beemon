# Interní API a MCP (zápis přes AI)

Osobní token vytvoříš v aplikaci: Nastavení → API tokeny. Token je vázaný na jedno včelařství a má
stejná oprávnění, jaká tam máš ty (Pozorovatel smí číst, Včelař zapisovat med a ošetření).
Při odebrání z včelařství token přestane fungovat.

## MCP

Endpoint `POST /mcp` (streamable HTTP), hlavička `Authorization: Bearer <token>`.

```bash
claude mcp add --transport http beemon https://beemon.jirizejda.cz/mcp \
  --header "Authorization: Bearer <token>"
```

Nástroje: `list_locations`, `list_hives`, `hive_weight_summary`, `list_harvests`, `record_harvest`,
`list_treatments`, `record_treatment`. Stanoviště a úly se zadávají názvem (stačí jednoznačná část,
bez ohledu na diakritiku a velikost písmen) nebo ID. Příklad: „na louce jsme v květnu vytočili 50 kg“
→ `record_harvest(location: "louka", amount_kg: 50, harvested_on: "2026-05-20")`.

## REST

Stejné operace pod `/api/v1` (hlavička `Authorization: Bearer <token>`, `Accept: application/json`):

| Metoda     | Cesta                  | Poznámka                                                                                            |
| ---------- | ---------------------- | --------------------------------------------------------------------------------------------------- |
| GET        | `/locations`, `/hives` |                                                                                                     |
| GET / POST | `/harvests`            | POST: `location`, `amount_kg`, volitelně `hive`, `harvested_on`, `honey_type`, `note`; GET `?year=` |
| GET / POST | `/treatments`          | POST: `product` a `location` nebo `hive`, volitelně `treated_on`, `note`                            |

Neznámé nebo nejednoznačné stanoviště vrátí `422` se seznamem dostupných názvů.

## Deník zásahů

- MCP: `list_journal`, `record_intervention`. REST: `GET` a `POST /api/v1/journal`.
- Typy: `inspection`, `feeding`, `treatment`, `monitoring`, `queen`, `boxes`, `frames`, `split`, `merge`,
  `move`, `other`. Cíl je `hives` (pole názvů, označení nebo ID), nebo `location` pro všechny jeho úly.

```json
{
    "type": "feeding",
    "location": "Zahrada",
    "occurred_on": "2026-09-01",
    "data": { "feed": "Invert", "amount": 2, "unit": "l" }
}
```

Nástavky (sklad, pořadí v úlu, počet rámků, mřížka, rámkové míry) zatím nemají API ani MCP, upravují se
jen ve webové aplikaci. Zápis typu `boxes` přes API nebo MCP přidá jen záznam do deníku, uspořádání úlu nezmění.

## Ladění příjmu z vah

Přijatá i odmítnutá data ukazuje ve webové aplikaci „Log měření“ (`/ingest-log`, z obrazovky Brány nebo z detailu úlu).
Mezi odmítnuté patří chybný nebo vypnutý klíč, chybná data a u bran i nepřiřazený kanál nebo vadná hodnota.
Uchovávají se 30 dní, nejvýš 10 záznamů za minutu na zařízení. Požadavek s neznámým klíčem vidí jen správce aplikace.
