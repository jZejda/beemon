# API pro příjem vah (Arduino)

Zařízení posílá měření na `POST /api/v1/ingest/weight`. Včelařství a úl se určí z API klíče
zařízení, který vznikne v aplikaci na stránce úlu (sekce _Váhy_). Klíč se zobrazí jen jednou.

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
