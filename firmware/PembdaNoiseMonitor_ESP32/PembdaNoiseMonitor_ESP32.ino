/* =========================================================================================
 * SMART NOISE CONTROL V2 - PEMBDAHUB IOT EDITION (v2.0.0-PRO)
 * Microcontroller : ESP32 (ESP-WROOM-32 / NodeMCU-32S)
 * Sensor Audio    : MAX9814 / MAX4466 (Analog Microphone -> GPIO 34 ADC1)
 * Display         : OLED 1.3" I2C (SH1106, Address 0x3C via Adafruit_SH110X)
 * Indikator LED   : Hijau (26), Kuning (27), Merah (33)
 * Buzzer Alarm    : Active Buzzer (GPIO 25)
 * Cloud Server    : https://perguruanpembda.com/noisecontrol
 * =========================================================================================
 * PIN HARDWARE (SESUAI RANGKAIAN AKTUAL):
 * 1. OLED SH1106 (I2C):
 *    - SDA  -> GPIO 21
 *    - SCL  -> GPIO 22
 *    - VCC  -> 3.3V
 *    - GND  -> GND
 *
 * 2. Sensor Suara MAX9814 / MAX4466 (Analog ADC1):
 *    - OUT  -> GPIO 34
 *    - VDD  -> 3.3V
 *    - GND  -> GND
 *
 * 3. Indikator 3 LED:
 *    - LED_GREEN  -> GPIO 26 (TENANG)
 *    - LED_YELLOW -> GPIO 27 (RAMAI)
 *    - LED_RED    -> GPIO 33 (RIBUT)
 *
 * 4. Active Buzzer:
 *    - BUZZER_PIN -> GPIO 25
 * =========================================================================================
 */

#include <Arduino.h>
#include <Wire.h>
#include <Adafruit_GFX.h>
#include <Adafruit_SH110X.h>
#include <math.h>
#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <freertos/FreeRTOS.h>
#include <freertos/task.h>

// =====================================
// PENGATURAN WIFI & CLOUD PEMBDAHUB
// =====================================
const char* WIFI_SSID     = "VST:BlackHole";      // Ganti dengan SSID WiFi/Hotspot Anda
const char* WIFI_PASSWORD = "pelita31";           // Ganti dengan Password WiFi Anda
const char* SERVER_URL    = "https://perguruanpembda.com/noisecontrol/api/telemetry";

// Token Alat (Salin dari dashboard https://perguruanpembda.com/noisecontrol)
const char* DEVICE_TOKEN  = "nd_GANTI_DENGAN_TOKEN_ALAT_ANDA";
const char* FIRMWARE_VER  = "2.0.0-PRO";

// =====================================
// KONFIGURASI PIN ESP32
// =====================================
// OLED SH1106
#define OLED_SDA 21
#define OLED_SCL 22

// Sensor Mic Analog (MAX9814 / MAX4466)
#define MIC_PIN 34

// LED 3 Warna
#define LED_GREEN  26
#define LED_YELLOW 27
#define LED_RED    33

// Active Buzzer
#define BUZZER_PIN 25

// =====================================
// OLED
// =====================================
Adafruit_SH1106G display(128, 64, &Wire, -1);

// =====================================
// KALIBRASI & AMBANG BATAS NOISE
// =====================================
#define SAMPLE_COUNT    1024
#define SAMPLE_DELAY_US 50

float baseCalibrationOffset = 81.0f; // Kalibrasi dasar ADC -> hening ~53 dB, ramai ~65 dB, keras ~79 dB
volatile float serverOffset = 0.0f;  // Offset tambahan dari dashboard PembdaHUB (OTA)

volatile float limitQuiet   = 61.0f; // Batas TENANG (< 61 dB) -> RAMAI (>= 61 dB)
volatile float limitNoisy   = 76.0f; // Batas RAMAI (61-75 dB) -> RIBUT (>= 76 dB)
#define HYSTERESIS 1.0f

volatile int alertDelaySeconds = 30; // Durasi RIBUT konstan sebelum kirim WA otomatis

uint16_t micSamples[SAMPLE_COUNT];

float soundLevel  = 0.0f;
float smoothLevel = 0.0f;
float peakLevel   = 0.0f;
float audioRMS    = 0.0f;

// =====================================
// STATUS KEBISINGAN
// =====================================
enum NoiseStatus {
  TENANG,
  RAMAI,
  RIBUT
};

NoiseStatus currentStatus = TENANG;

// =====================================
// TIMER BUZZER & DURASI RIBUT KONSTAN
// =====================================
unsigned long buzzerTimer     = 0;
bool buzzerState              = false;
unsigned long dangerStartTime = 0;
int currentDangerSeconds      = 0;

// =====================================
// TELEMETRI ANTAR-CORE (FREERTOS CORE 0)
// =====================================
portMUX_TYPE dataMux = portMUX_INITIALIZER_UNLOCKED;
volatile float sharedLevel               = 0.0f;
volatile float sharedPeak                = 0.0f;
volatile int   sharedDangerSec           = 0;
volatile bool  requestImmediateTelemetry = false;
volatile int   lastHttpCode              = 0;
char classNameBuf[32]                    = "Ruang Kelas";
TaskHandle_t telemetryTaskHandle         = NULL;

// =====================================
// SETUP OLED
// =====================================
void setupOLED() {
  Wire.begin(OLED_SDA, OLED_SCL);

  if (!display.begin(0x3C, true)) {
    Serial.println("OLED tidak ditemukan!");
  } else {
    display.clearDisplay();
    display.setTextColor(SH110X_WHITE);

    display.setTextSize(1);
    display.setCursor(10, 15);
    display.println("SMART NOISE");

    display.setCursor(25, 30);
    display.println("CONTROL V2");

    display.setCursor(14, 46);
    display.println("Connecting WiFi...");
    display.display();
  }

  delay(800);
}

// =====================================
// SETUP SENSOR MIC (GPIO 34)
// =====================================
void setupSensor() {
  analogReadResolution(12);
  analogSetPinAttenuation(MIC_PIN, ADC_11db);

  for (int i = 0; i < 100; i++) {
    analogRead(MIC_PIN);
  }
}

// =====================================
// MEMBACA SUARA (RMS + DC BIAS REMOVAL)
// =====================================
float readSoundLevel() {
  double sum = 0;

  for (int i = 0; i < SAMPLE_COUNT; i++) {
    micSamples[i] = analogRead(MIC_PIN);
    sum += micSamples[i];
    delayMicroseconds(SAMPLE_DELAY_US);
  }

  float mean = sum / SAMPLE_COUNT;
  double sumSquares = 0;

  for (int i = 0; i < SAMPLE_COUNT; i++) {
    float centered = micSamples[i] - mean;
    sumSquares += centered * centered;
  }

  audioRMS = sqrt(sumSquares / SAMPLE_COUNT);

  // Kurva tenang & stabil: hening ~53 dB, bicara ~65 dB, keras ~79 dB
  float dbFS = 24.0f * log10f((audioRMS / 2048.0f) + 0.000001f);
  float level = dbFS + baseCalibrationOffset + serverOffset;

  return constrain(level, 0.0f, 100.0f);
}

// =====================================
// KLASIFIKASI KEBISINGAN DENGAN HYSTERESIS
// =====================================
void classifyNoise(float level) {
  NoiseStatus newStatus = currentStatus;
  float q = limitQuiet;
  float n = limitNoisy;

  switch (currentStatus) {
    case TENANG:
      if (level > n + HYSTERESIS) {
        newStatus = RIBUT;
      } else if (level > q + HYSTERESIS) {
        newStatus = RAMAI;
      }
      break;

    case RAMAI:
      if (level > n + HYSTERESIS) {
        newStatus = RIBUT;
      } else if (level < q - HYSTERESIS) {
        newStatus = TENANG;
      }
      break;

    case RIBUT:
      if (level < q - HYSTERESIS) {
        newStatus = TENANG;
      } else if (level < n - HYSTERESIS) {
        newStatus = RAMAI;
      }
      break;
  }

  if (newStatus != currentStatus) {
    currentStatus = newStatus;
    buzzerTimer = millis();
    buzzerState = false;
  }

  // Hitung durasi konstan RIBUT untuk pemicu WhatsApp PembdaHUB
  if (currentStatus == RIBUT) {
    if (dangerStartTime == 0) dangerStartTime = millis();
    currentDangerSeconds = (millis() - dangerStartTime) / 1000;
  } else {
    dangerStartTime = 0;
    currentDangerSeconds = 0;
  }
}

// =====================================
// KONTROL LED (26, 27, 33)
// =====================================
void controlLED() {
  digitalWrite(LED_GREEN, LOW);
  digitalWrite(LED_YELLOW, LOW);
  digitalWrite(LED_RED, LOW);

  switch (currentStatus) {
    case TENANG:
      digitalWrite(LED_GREEN, HIGH);
      break;
    case RAMAI:
      digitalWrite(LED_YELLOW, HIGH);
      break;
    case RIBUT:
      digitalWrite(LED_RED, HIGH);
      break;
  }
}

// =====================================
// KONTROL BUZZER (GPIO 25)
// =====================================
void controlBuzzer() {
  unsigned long currentTime = millis();
  unsigned long interval;
  unsigned long duration;

  if (currentStatus == TENANG) {
    buzzerState = false;
    digitalWrite(BUZZER_PIN, LOW);
    return;
  }

  if (currentStatus == RAMAI) {
    interval = 1500;
    duration = 150;
  } else {
    interval = 500;
    duration = 250;
  }

  unsigned long elapsed = currentTime - buzzerTimer;
  unsigned long phase = elapsed % interval;
  buzzerState = (phase < duration);

  digitalWrite(BUZZER_PIN, buzzerState ? HIGH : LOW);
}

// =====================================
// NAMA STATUS
// =====================================
String getStatusName() {
  switch (currentStatus) {
    case TENANG: return "TENANG";
    case RAMAI:  return "RAMAI";
    case RIBUT:  return "RIBUT";
  }
  return "UNKNOWN";
}

// =====================================
// TAMPILAN OLED
// =====================================
void displayOLED() {
  display.clearDisplay();

  // Judul + Indikator Cloud PembdaHUB
  display.setTextSize(1);
  display.setCursor(0, 0);
  display.print("NOISE CTRL");

  display.setCursor(78, 0);
  if (WiFi.status() != WL_CONNECTED) {
    display.print("Offline");
  } else if (lastHttpCode == 200) {
    display.print("Cloud OK");
  } else if (lastHttpCode != 0) {
    display.printf("Err %d", lastHttpCode);
  } else {
    display.print("Wifi On");
  }

  display.drawLine(0, 11, 127, 11, SH110X_WHITE);

  // Status
  display.setCursor(0, 15);
  display.print("STATUS: ");

  display.setTextSize(2);
  display.setCursor(55, 13);
  display.println(getStatusName());

  display.setTextSize(1);

  // Level noise
  display.setCursor(0, 36);
  display.print("LEVEL: ");
  display.print(soundLevel, 1);
  display.print(" / 100");

  // LED dan buzzer
  display.setCursor(0, 47);
  display.print("LED: ");
  if (currentStatus == TENANG)      display.print("GREEN");
  else if (currentStatus == RAMAI)  display.print("YELLOW");
  else                              display.print("RED");

  display.setCursor(82, 47);
  display.print("BZ:");
  display.print(buzzerState ? "ON" : "OFF");

  // Bar graph
  int barWidth = map(constrain((int)soundLevel, 0, 100), 0, 100, 0, 126);
  display.drawRect(0, 57, 128, 7, SH110X_WHITE);
  if (barWidth > 0) {
    display.fillRect(1, 58, barWidth, 5, SH110X_WHITE);
  }

  display.display();
}

// =====================================
// KIRIM TELEMETRI KE CLOUD PEMBDAHUB
// =====================================
void sendTelemetry(float lvl, float peak, int dangerDuration) {
  if (WiFi.status() != WL_CONNECTED) return;

  WiFiClientSecure secureClient;
  secureClient.setInsecure();

  HTTPClient http;
  bool beginOk = String(SERVER_URL).startsWith("https")
      ? http.begin(secureClient, SERVER_URL)
      : http.begin(SERVER_URL);
  if (!beginOk) { lastHttpCode = -1; return; }

  http.addHeader("Content-Type", "application/json");
  http.addHeader("Accept", "application/json");
  http.addHeader("X-Device-Token", DEVICE_TOKEN);
  http.setTimeout(5000);

  StaticJsonDocument<256> doc;
  doc["token"]           = DEVICE_TOKEN;
  doc["db"]              = roundf(lvl * 10.0f) / 10.0f;
  doc["peak_db"]         = roundf(peak * 10.0f) / 10.0f;
  doc["danger_duration"] = dangerDuration;
  doc["offset_applied"]  = true;
  doc["firmware"]        = FIRMWARE_VER;

  String jsonString;
  serializeJson(doc, jsonString);

  int httpCode = http.POST(jsonString);
  lastHttpCode = httpCode;
  Serial.printf("[Telemetri] Kirim %.1f (Ribut: %ds) | HTTP: %d\n", lvl, dangerDuration, httpCode);

  if (httpCode == 200) {
    String response = http.getString();
    StaticJsonDocument<1024> resDoc;
    DeserializationError error = deserializeJson(resDoc, response);
    if (!error) {
      if (resDoc.containsKey("threshold_yellow"))   limitQuiet        = resDoc["threshold_yellow"].as<float>();
      if (resDoc.containsKey("threshold_red"))      limitNoisy        = resDoc["threshold_red"].as<float>();
      if (resDoc.containsKey("calibration_offset")) serverOffset      = resDoc["calibration_offset"].as<float>();
      if (resDoc.containsKey("alert_delay"))        alertDelaySeconds = resDoc["alert_delay"].as<int>();

      if (resDoc.containsKey("classroom")) {
        const char* cls = resDoc["classroom"] | "Ruang Kelas";
        portENTER_CRITICAL(&dataMux);
        strncpy(classNameBuf, cls, sizeof(classNameBuf) - 1);
        classNameBuf[sizeof(classNameBuf) - 1] = '\0';
        portEXIT_CRITICAL(&dataMux);
      }
    }
  }
  http.end();
}

// =====================================
// BACKGROUND TASK CORE 0 (WIFI + HTTPS)
// =====================================
void telemetryTask(void *pvParameters) {
  unsigned long lastSendTime = 0;
  const unsigned long TELEMETRY_INTERVAL_MS = 4000;

  for (;;) {
    unsigned long now = millis();
    bool shouldSend = false;

    if (WiFi.status() == WL_CONNECTED) {
      if (requestImmediateTelemetry || (now - lastSendTime >= TELEMETRY_INTERVAL_MS)) {
        shouldSend = true;
        requestImmediateTelemetry = false;
      }
    }

    if (shouldSend) {
      lastSendTime = now;
      portENTER_CRITICAL(&dataMux);
      float sLvl  = sharedLevel;
      float sPeak = sharedPeak;
      int sDur    = sharedDangerSec;
      portEXIT_CRITICAL(&dataMux);
      sendTelemetry(sLvl, sPeak, sDur);
    }

    if (WiFi.status() != WL_CONNECTED) {
      static unsigned long lastReconnect = 0;
      if (now - lastReconnect >= 10000) {
        lastReconnect = now;
        Serial.println("[WiFi] Reconnecting...");
        WiFi.reconnect();
      }
    }

    vTaskDelay(pdMS_TO_TICKS(100));
  }
}

// =====================================
// SERIAL MONITOR
// =====================================
void printSerial() {
  Serial.print("LEVEL: ");
  Serial.print(soundLevel, 1);
  Serial.print(" | RMS: ");
  Serial.print(audioRMS, 1);
  Serial.print(" | STATUS: ");
  Serial.print(getStatusName());
  Serial.print(" | BUZZER: ");
  Serial.print(buzzerState ? "ON" : "OFF");
  Serial.print(" | HTTP: ");
  Serial.println(lastHttpCode);
}

// =====================================
// SETUP
// =====================================
void setup() {
  Serial.begin(115200);

  pinMode(LED_GREEN, OUTPUT);
  pinMode(LED_YELLOW, OUTPUT);
  pinMode(LED_RED, OUTPUT);
  pinMode(BUZZER_PIN, OUTPUT);

  digitalWrite(BUZZER_PIN, LOW);
  digitalWrite(LED_GREEN, LOW);
  digitalWrite(LED_YELLOW, LOW);
  digitalWrite(LED_RED, LOW);

  setupOLED();
  setupSensor();

  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  Serial.printf("\n[WiFi] Menghubungkan ke: %s ", WIFI_SSID);

  int retry = 0;
  while (WiFi.status() != WL_CONNECTED && retry < 15) {
    delay(300);
    Serial.print(".");
    retry++;
  }
  Serial.println(WiFi.status() == WL_CONNECTED ? "\n[WiFi] Terhubung! IP: " + WiFi.localIP().toString() : "\n[WiFi] Mode Offline (reconnect di background).");

  xTaskCreatePinnedToCore(telemetryTask, "TelemetryTask", 8192, NULL, 1, &telemetryTaskHandle, 0);

  Serial.println("==========================");
  Serial.println(" SMART NOISE CONTROL V2");
  Serial.println("==========================");
  Serial.println("MIC READY (GPIO 34) | LED (26,27,33) | BUZZER (25)");
}

// =====================================
// LOOP UTAMA (CORE 1)
// =====================================
void loop() {
  // Baca sensor (tahan pembacaan saat buzzer bunyi agar tidak memicu diri sendiri)
  if (!buzzerState) {
    float raw = readSoundLevel();
    smoothLevel = (smoothLevel * 0.72f) + (raw * 0.28f);
    soundLevel = smoothLevel;
  }

  if (soundLevel > peakLevel) {
    peakLevel = soundLevel;
  } else {
    peakLevel *= 0.985f;
  }

  // Tentukan status & kontrol perangkat
  classifyNoise(soundLevel);
  controlLED();
  controlBuzzer();

  // Kirim data ke Core 0 secara thread-safe
  portENTER_CRITICAL(&dataMux);
  sharedLevel     = soundLevel;
  sharedPeak      = peakLevel;
  sharedDangerSec = currentDangerSeconds;
  portEXIT_CRITICAL(&dataMux);

  // Picu kirim instan saat durasi RIBUT konstan baru mencapai target alertDelaySeconds
  static bool prevSustained = false;
  bool isSustained = (currentStatus == RIBUT && currentDangerSeconds >= alertDelaySeconds);
  if (isSustained && !prevSustained) {
    requestImmediateTelemetry = true;
  }
  prevSustained = isSustained;

  // Update OLED & Serial
  displayOLED();
  printSerial();

  delay(50);
}
