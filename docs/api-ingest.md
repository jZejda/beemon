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

## Úprava dokumentace API

Dokumentace se generuje z kódu (Scramble). Po změně endpointu spusť `make openapi` a commitni
`docs/openapi.json`, jinak neprojdou testy.
