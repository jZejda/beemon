// Úlová váha pro Beemon: ESP32 + HX711.
// Probudí se, zváží úl, odešle měření přes HTTPS a zase usne.
//
// Knihovna: "HX711" (Bogdan Necula, bogde) z Library Manageru.
// Desku nastav na svůj typ ESP32. Popis API: https://beemon.jirizejda.cz/docs/api

#include <HTTPClient.h>
#include <HX711.h>
#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <time.h>

#include "secrets.h"

// --- Zapojení ---
const int HX711_DOUT_PIN = 16;
const int HX711_SCK_PIN = 4;
const int BATTERY_PIN = -1;            // pin ADC za děličem napětí, -1 = baterii neměřit
const float BATTERY_DIVIDER = 2.0f;    // poměr děliče

// --- Kalibrace (viz docs/api-ingest.md) ---
const long SCALE_OFFSET = 0;           // surová hodnota prázdné váhy
const float SCALE_FACTOR = 1.0f;       // surové jednotky na 1 gram

// --- Chování ---
const char *API_URL = "https://beemon.jirizejda.cz/api/v1/ingest/weight";
const uint64_t SLEEP_SECONDS = 15 * 60;
const int QUEUE_SIZE = 96;             // 24 hodin měření po 15 minutách

// Kořenový certifikát ISRG Root X1 (Let's Encrypt), platí do 4. 6. 2035.
static const char ROOT_CA[] PROGMEM = R"CERT(
-----BEGIN CERTIFICATE-----
MIIFazCCA1OgAwIBAgIRAIIQz7DSQONZRGPgu2OCiwAwDQYJKoZIhvcNAQELBQAw
TzELMAkGA1UEBhMCVVMxKTAnBgNVBAoTIEludGVybmV0IFNlY3VyaXR5IFJlc2Vh
cmNoIEdyb3VwMRUwEwYDVQQDEwxJU1JHIFJvb3QgWDEwHhcNMTUwNjA0MTEwNDM4
WhcNMzUwNjA0MTEwNDM4WjBPMQswCQYDVQQGEwJVUzEpMCcGA1UEChMgSW50ZXJu
ZXQgU2VjdXJpdHkgUmVzZWFyY2ggR3JvdXAxFTATBgNVBAMTDElTUkcgUm9vdCBY
MTCCAiIwDQYJKoZIhvcNAQEBBQADggIPADCCAgoCggIBAK3oJHP0FDfzm54rVygc
h77ct984kIxuPOZXoHj3dcKi/vVqbvYATyjb3miGbESTtrFj/RQSa78f0uoxmyF+
0TM8ukj13Xnfs7j/EvEhmkvBioZxaUpmZmyPfjxwv60pIgbz5MDmgK7iS4+3mX6U
A5/TR5d8mUgjU+g4rk8Kb4Mu0UlXjIB0ttov0DiNewNwIRt18jA8+o+u3dpjq+sW
T8KOEUt+zwvo/7V3LvSye0rgTBIlDHCNAymg4VMk7BPZ7hm/ELNKjD+Jo2FR3qyH
B5T0Y3HsLuJvW5iB4YlcNHlsdu87kGJ55tukmi8mxdAQ4Q7e2RCOFvu396j3x+UC
B5iPNgiV5+I3lg02dZ77DnKxHZu8A/lJBdiB3QW0KtZB6awBdpUKD9jf1b0SHzUv
KBds0pjBqAlkd25HN7rOrFleaJ1/ctaJxQZBKT5ZPt0m9STJEadao0xAH0ahmbWn
OlFuhjuefXKnEgV4We0+UXgVCwOPjdAvBbI+e0ocS3MFEvzG6uBQE3xDk3SzynTn
jh8BCNAw1FtxNrQHusEwMFxIt4I7mKZ9YIqioymCzLq9gwQbooMDQaHWBfEbwrbw
qHyGO0aoSCqI3Haadr8faqU9GY/rOPNk3sgrDQoo//fb4hVC1CLQJ13hef4Y53CI
rU7m2Ys6xt0nUW7/vGT1M0NPAgMBAAGjQjBAMA4GA1UdDwEB/wQEAwIBBjAPBgNV
HRMBAf8EBTADAQH/MB0GA1UdDgQWBBR5tFnme7bl5AFzgAiIyBpY9umbbjANBgkq
hkiG9w0BAQsFAAOCAgEAVR9YqbyyqFDQDLHYGmkgJykIrGF1XIpu+ILlaS/V9lZL
ubhzEFnTIZd+50xx+7LSYK05qAvqFyFWhfFQDlnrzuBZ6brJFe+GnY+EgPbk6ZGQ
3BebYhtF8GaV0nxvwuo77x/Py9auJ/GpsMiu/X1+mvoiBOv/2X/qkSsisRcOj/KK
NFtY2PwByVS5uCbMiogziUwthDyC3+6WVwW6LLv3xLfHTjuCvjHIInNzktHCgKQ5
ORAzI4JMPJ+GslWYHb4phowim57iaztXOoJwTdwJx4nLCgdNbOhdjsnvzqvHu7Ur
TkXWStAmzOVyyghqpZXjFaH3pO3JLF+l+/+sKAIuvtd7u+Nxe5AW0wdeRlN8NwdC
jNPElpzVmbUq4JUagEiuTDkHzsxHpFKVK7q4+63SM1N95R1NbdWhscdCb+ZAJzVc
oyi3B43njTOQ5yOf+1CceWxG1bQVs5ZufpsMljq4Ui0/1lvh+wjChP4kqKOJ2qxq
4RgqsahDYVvTH9w7jXbyLeiNdd8XM2w9U/t7y0Ff/9yi0GE44Za4rF2LN9d11TPA
mRGunUHBcnWEvgJBQl9nJEiU0Zsnvgc/ubhPgXRR4Xq37Z0j4r7g1SgEEzwxA57d
emyPxgcYxn/eR44/KJ4EBs+lVDR3veyJm+kXQ99b21/+jh5Xos1AnX5iItreGCc=
-----END CERTIFICATE-----
)CERT";

struct Measurement {
  time_t at;       // 0 = čas neznámý, server použije čas příjmu
  float weightG;
  float batteryV;  // < 0 = neměří se
};

// Neodeslaná měření přežijí hluboký spánek (ne odpojení napájení).
RTC_DATA_ATTR Measurement queue[QUEUE_SIZE];
RTC_DATA_ATTR int queued = 0;

void enqueue(const Measurement &m) {
  if (queued == QUEUE_SIZE) {  // plno: zahodí se nejstarší
    memmove(queue, queue + 1, sizeof(Measurement) * (QUEUE_SIZE - 1));
    queued--;
  }
  queue[queued++] = m;
}

void dequeue() {
  queued--;
  memmove(queue, queue + 1, sizeof(Measurement) * queued);
}

bool clockIsSet() {
  return time(nullptr) > 1700000000;
}

bool readWeight(float &grams) {
  HX711 scale;
  scale.begin(HX711_DOUT_PIN, HX711_SCK_PIN);

  // Pozor: žádné tare() při startu, vynulovalo by to váhu úlu.
  if (!scale.wait_ready_timeout(2000)) {
    return false;
  }
  scale.set_offset(SCALE_OFFSET);
  scale.set_scale(SCALE_FACTOR);

  Serial.printf("Surova hodnota: %ld\n", scale.read_average(10));
  grams = scale.get_units(10);
  scale.power_down();

  // Šum prázdné váhy kolem nuly; API záporná čísla odmítá.
  if (grams < 0 && grams > -500) {
    grams = 0;
  }
  return grams >= 0 && grams <= 500000;
}

float readBattery() {
  if (BATTERY_PIN < 0) {
    return -1;
  }
  return analogReadMilliVolts(BATTERY_PIN) * BATTERY_DIVIDER / 1000.0f;
}

bool connectWifi() {
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  const unsigned long start = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - start < 20000) {
    delay(250);
  }
  return WiFi.status() == WL_CONNECTED;
}

// Bez správného času neprojde ověření certifikátu.
bool syncClock() {
  configTime(0, 0, "pool.ntp.org", "time.google.com");

  const unsigned long start = millis();
  while (!clockIsSet() && millis() - start < 15000) {
    delay(250);
  }
  return clockIsSet();
}

// Vrací HTTP kód, záporné číslo = chyba spojení.
int send(const Measurement &m) {
  String body = "{\"weight_g\":" + String(m.weightG, 0);

  if (m.at > 0) {
    char iso[25];
    struct tm utc;
    gmtime_r(&m.at, &utc);
    strftime(iso, sizeof(iso), "%Y-%m-%dT%H:%M:%SZ", &utc);
    body += ",\"measured_at\":\"" + String(iso) + "\"";
  }
  if (m.batteryV >= 0) {
    body += ",\"battery_v\":" + String(m.batteryV, 2);
  }
  body += "}";

  WiFiClientSecure client;
  client.setCACert(ROOT_CA);

  HTTPClient http;
  http.setConnectTimeout(10000);
  http.setTimeout(15000);
  if (!http.begin(client, API_URL)) {
    return -1;
  }
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Accept", "application/json");
  http.addHeader("X-Api-Key", BEEMON_API_KEY);

  const int code = http.POST(body);
  Serial.printf("%s -> %d %s\n", body.c_str(), code, http.getString().c_str());
  http.end();
  return code;
}

void sendQueue() {
  while (queued > 0) {
    const int code = send(queue[0]);

    // 201 uloženo, 200 už existovalo, 422 neplatná data (opakování nepomůže).
    if (code == 200 || code == 201 || code == 422) {
      dequeue();
      continue;
    }
    break;  // bez spojení, 401, 429, 5xx: zkusí se po probuzení
  }
}

void setup() {
  Serial.begin(115200);
  delay(200);

  float grams = 0;
  const bool measured = readWeight(grams);
  const bool online = connectWifi() && syncClock();

  if (measured) {
    enqueue({clockIsSet() ? time(nullptr) : 0, grams, readBattery()});
  } else {
    Serial.println("HX711 neodpovida nebo je hodnota mimo rozsah, zkontroluj zapojeni a kalibraci.");
  }

  if (online) {
    sendQueue();
  }

  WiFi.disconnect(true);
  Serial.flush();
  esp_sleep_enable_timer_wakeup(SLEEP_SECONDS * 1000000ULL);
  esp_deep_sleep_start();
}

void loop() {}
