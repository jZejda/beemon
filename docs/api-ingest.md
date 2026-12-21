# API pro příjem vah (Arduino)

Zařízení posílá měření na `POST /api/v1/ingest/weight`. Včelařství a úl se určí z API klíče
zařízení, který vznikne v aplikaci na stránce úlu (sekce _Váhy_). Klíč se zobrazí jen jednou.

- Interaktivní dokumentace (Swagger/OpenAPI): <https://beemon.jirizejda.cz/docs/api>
- Specifikace pro nástroje a generátory: [openapi.json](openapi.json)
- Ukázka pro ESP32 s HX711: [arduino/beemon_scale](arduino/beemon_scale/beemon_scale.ino)

Posílejte vždy na `https://`. Požadavek na `http://` dostane `308` a bez následování přesměrování
se měření neuloží.

## Požadavek

Hlavička `X-Api-Key: bmk_...`, tělo JSON:

| Pole            | Povinné | Popis                                                                 |
| --------------- | ------- | --------------------------------------------------------------------- |
| `weight_g`      | ano     | váha v gramech (0–500000)                                             |
| `measured_at`   | ne      | ISO 8601, třeba `2026-12-19T10:00:00Z`; bez něj se použije čas příjmu |
| `temperature_c` | ne      | teplota v °C (-60 až 100)                                             |
| `battery_v`     | ne      | napětí baterie ve V                                                   |

```bash
curl -X POST https://beemon.jirizejda.cz/api/v1/ingest/weight \
  -H "X-Api-Key: bmk_..." -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"weight_g": 41250, "temperature_c": 14.2, "battery_v": 3.8}'
```

## Odpovědi

- `201` měření uloženo, `200` už existovalo (stejné `measured_at`, hodnoty se přepsaly)
- `401` chybný, vypnutý nebo chybějící klíč
- `422` neplatná data
- `429` moc požadavků (limit 120/min na klíč)

Opakované odeslání stejného měření (se stejným `measured_at`) je bezpečné. Zařízení s hodinami (RTC)
by mělo posílat `measured_at`, aby se po výpadku spojení dala měření odeslat dodatečně.

## ESP32 krok za krokem

1. V Arduino IDE doinstaluj desky ESP32 (Espressif) a knihovnu **HX711** od _bogde_.
2. Zkopíruj `secrets.h.example` jako `secrets.h` a doplň Wi-Fi a API klíč.
3. Zapoj HX711: `DOUT` na GPIO 16, `SCK` na GPIO 4 (piny jdou změnit ve sketchi).
4. **Kalibrace:** nahraj sketch a sleduj sériový monitor (115200), vypisuje `Surova hodnota`.
    - prázdná váha (bez úlu): hodnotu zapiš do `SCALE_OFFSET`,
    - polož známé závaží, třeba 10 000 g: `SCALE_FACTOR = (surová − SCALE_OFFSET) / 10000`.
5. Nahraj znovu a v aplikaci v detailu úlu zkontroluj, že měření dorazilo.

Sketch měří každých 15 minut a mezi měřeními spí. Neodeslaná měření (až 24 hodin) drží v paměti,
která přežije spánek, ale ne odpojení napájení. Ověřuje certifikát proti kořeni ISRG Root X1
(platí do 2035); kdyby se na webu změnila certifikační autorita, je potřeba ve sketchi vyměnit `ROOT_CA`.

## Brána s více váhami

Jedna jednotka na stanovišti (ESP32 s GSM) posílá váhy z více úlů a teplotu s vlhkostí stanoviště.

1. V aplikaci v sekci **Brány** založ bránu a zkopíruj klíč `bmg_...` (zobrazí se jen jednou).
2. V detailu brány přiřaď kanály k úlům téhož stanoviště. Kanál je číslo nebo krátký kód portu,
   na kterém je váha zapojená.

`POST /api/v1/ingest/weights`, hlavička `X-Api-Key: bmg_...`:

```bash
curl -X POST https://beemon.jirizejda.cz/api/v1/ingest/weights \
  -H "X-Api-Key: bmg_..." -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{
    "measured_at": "2026-12-21T10:00:00Z",
    "battery_v": 3.9,
    "environment": { "temperature_c": 14.2, "humidity_pct": 68 },
    "readings": [
      { "channel": "1", "weight_g": 41250 },
      { "channel": "2", "weight_g": 38900 }
    ]
  }'
```

- `environment`, `battery_v` i `measured_at` jsou nepovinné. Musí přijít `readings` nebo `environment`.
- Nejvýš 32 vah v jednom požadavku, každý kanál jen jednou.
- Vadná váha (`null`, mimo 0 až 500000 g) nebo čidlo mimo rozsah neshodí požadavek: ostatní se uloží
  a vadné se vrátí v `rejected`. Data vypnuté váhy se vrátí tamtéž.
- Kanál bez úlu se **neuloží**, vrátí se v `unknown_channels` a aplikace ho nabídne k přiřazení.
- Odpověď `201` (něco nového) nebo `200` (už existovalo či nebylo co uložit). Po obou může zařízení
  měření zahodit; `401`, `429` a `5xx` má zkusit znovu později.
- Každé odeslané dávce z minulosti patří vlastní `measured_at`, jeden požadavek na jeden čas.

```json
{
    "measured_at": "2026-12-21T10:00:00+00:00",
    "stored": ["1", "2"],
    "unknown_channels": [],
    "rejected": []
}
```

## Úprava dokumentace API

Dokumentace se generuje z kódu (Scramble). Po změně endpointu spusť `make openapi` a commitni
`docs/openapi.json`, jinak neprojdou testy.
