/* =========================================================================================
 * PEMBDA NOISE CONTROL & CLASSROOM MONITORING SYSTEM (v1.4.0-PRO)
 * Microcontroller : ESP32 (ESP-WROOM-32 / NodeMCU-32S)
 * Sensor Audio    : INMP441 (Digital I2S MEMS Microphone)
 * Display         : OLED 1.3" I2C (SH1106, Address 0x3C via Adafruit_SH110X)
 * Indikator LED   : Hijau (18), Kuning (19), Merah (23)
 * Buzzer Alarm    : Active Buzzer (GPIO 4)
 * Cloud Server    : https://perguruanpembda.com/noisecontrol
 * =========================================================================================
 * PIN HARDWARE:
 * 1. INMP441 Microphone (I2S):
 *    - SCK  -> GPIO 26  (Serial Clock / BCLK)
 *    - WS   -> GPIO 25  (Word Select / LRCK)
 *    - SD   -> GPIO 32  (Serial Data Out)
 *    - VDD  -> 3.3V
 *    - GND  -> GND
 *    - L/R  -> GND (Left Channel)
 *
 * 2. OLED 1.3" (I2C):
 *    - SDA  -> GPIO 21
 *    - SCL  -> GPIO 22
 *    - VCC  -> 3.3V
 *    - GND  -> GND
 *
 * 3. 3x Indikator LED:
 *    - LED Hijau  (Aman)          -> GPIO 18 (Resistor 220-330 Ohm ke GND)
 *    - LED Kuning (Sedikit Ribut) -> GPIO 19 (Resistor 220-330 Ohm ke GND)
 *    - LED Merah  (Terlalu Ribut) -> GPIO 23 (Resistor 220-330 Ohm ke GND)
 *
 * 4. Buzzer Alarm:
 *    - Positif (+) / VCC          -> GPIO 4  (Alarm Bunyi Saat Ribut)
 *    - Negatif (-) / GND          -> GND
 * =========================================================================================
 */

#include <Arduino.h>
#include <Wire.h>
#include <Adafruit_GFX.h>
#include <Adafruit_SH110X.h>
#include <driver/i2s.h>
#include <math.h>
#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <freertos/FreeRTOS.h>
#include <freertos/task.h>

// ================= PENGATURAN WIFI & SERVER =================
const char* WIFI_SSID     = "VST:BlackHole";      // Ganti dengan SSID WiFi/Hotspot Anda
const char* WIFI_PASSWORD = "pelita31";           // Ganti dengan Password WiFi Anda
const char* SERVER_URL    = "https://perguruanpembda.com/noisecontrol/api/telemetry";

// Token Alat (Salin dari dashboard https://perguruanpembda.com/noisecontrol)
const char* DEVICE_TOKEN  = "nd_GANTI_DENGAN_TOKEN_ALAT_ANDA";
const char* FIRMWARE_VER  = "1.4.0-PRO";

// ================= PIN MAPPING =================
#define MIC_SCK  26   // Pin SCK INMP441 (GPIO 26)
#define MIC_WS   25   // Pin WS INMP441  (GPIO 25)
#define MIC_SD   32   // Pin SD INMP441  (GPIO 32)
#define I2S_PORT I2S_NUM_0

#define PIN_LED_HIJAU   18
#define PIN_LED_KUNING  19
#define PIN_LED_MERAH   23
#define PIN_BUZZER      4    // Pin Buzzer Alarm (GPIO 4)

// Inisialisasi Layar OLED SH1106 (128x64 I2C)
Adafruit_SH1106G oled(128, 64, &Wire, -1);

// Ambang Batas Desibel Suara, Kalibrasi & Durasi Bising Konstan (Otomatis Sync OTA dari Server)
volatile float thresholdGreen   = 55.0f; // < thresholdYellow : AMAN (LED Hijau)
volatile float thresholdYellow  = 65.0f; // >= thresholdYellow : SEDANG (LED Kuning)
volatile float thresholdRed     = 80.0f; // >= thresholdRed : BAHAYA (LED Merah + Buzzer)
volatile float calibrationOffset = 0.0f; // Offset kalibrasi dari server (dB)
volatile int   alertDelaySeconds = 30;   // Durasi bising konstan sebelum kirim WhatsApp

// Pelacak Durasi Bising Konstan (Filter Anti-False Alarm Dentuman Sesaat)
unsigned long dangerStartTime = 0; // Waktu awal suara bising konstan >= thresholdRed
int currentDangerSeconds = 0;      // Durasi bising konstan aktif dalam detik

// Pelacak Buzzer agar suara buzzer sendiri tidak ikut terukur oleh mikrofon INMP441
bool isBuzzerActive = false;
unsigned long lastBuzzerOffTime = 0;

// Variabel Antar-Core (FreeRTOS Dual Core Async Telemetry + Spinlock Mutex)
portMUX_TYPE dataMux = portMUX_INITIALIZER_UNLOCKED;
volatile float sharedRawDb              = 45.0f;
volatile float sharedRawPeak            = 45.0f;
volatile int   sharedDangerSec          = 0;
volatile bool  requestImmediateTelemetry = false;
volatile int   lastHttpCode             = 0;     // 200 = Cloud OK, <0 / >200 = Error
volatile bool  isAlertSent              = false;
char classNameBuf[32]                   = "Ruang Kelas";
TaskHandle_t telemetryTaskHandle        = NULL;

// Buffer Audio I2S
#define SAMPLES_COUNT 512
int32_t samples[SAMPLES_COUNT];

// State Audio & Filter High-Pass DC Blocker
float rawDb        = 45.0f;
float rawPeakDb    = 45.0f;
float currentDb    = 45.0f;
float peakDb       = 45.0f;
String currentStatus = "safe";

// ================= SETUP I2S INMP441 =================
void setupI2S() {
    i2s_config_t config = {};
    config.mode = (i2s_mode_t)(I2S_MODE_MASTER | I2S_MODE_RX);
    config.sample_rate = 16000;
    config.bits_per_sample = I2S_BITS_PER_SAMPLE_32BIT;
    config.channel_format = I2S_CHANNEL_FMT_ONLY_LEFT;
    config.communication_format = I2S_COMM_FORMAT_STAND_I2S;
    config.intr_alloc_flags = 0;
    config.dma_buf_count = 4;
    config.dma_buf_len = 256;
    config.use_apll = false;
    config.tx_desc_auto_clear = false;
    config.fixed_mclk = 0;

    esp_err_t hasil = i2s_driver_install(I2S_PORT, &config, 0, nullptr);
    if (hasil != ESP_OK) {
        Serial.println("[I2S] Driver install gagal!");
    }

    i2s_pin_config_t pins = {};
    pins.mck_io_num = I2S_PIN_NO_CHANGE;
    pins.bck_io_num = MIC_SCK;
    pins.ws_io_num = MIC_WS;
    pins.data_out_num = I2S_PIN_NO_CHANGE;
    pins.data_in_num = MIC_SD;

    hasil = i2s_set_pin(I2S_PORT, &pins);
    if (hasil != ESP_OK) {
        Serial.println("[I2S] Set pin gagal!");
    }

    // Buang data awal mikrofon agar stabil
    for (int i = 0; i < 4; i++) {
        size_t dibaca = 0;
        i2s_read(I2S_PORT, samples, sizeof(samples), &dibaca, pdMS_TO_TICKS(100));
    }
}

// ================= BACA SUARA & HITUNG DESIBEL (HIGH-PASS DC BLOCKER) =================
float readNoiseLevel() {
    size_t bytesRead = 0;
    esp_err_t hasil = i2s_read(I2S_PORT, samples, sizeof(samples), &bytesRead, pdMS_TO_TICKS(40));
    int jumlah = bytesRead / sizeof(int32_t);

    if (hasil != ESP_OK || jumlah == 0) {
        return 35.0f;
    }

    // High-pass DC-blocking filter persisten untuk menghilangkan DC offset & dengung sub-bass
    static double prevX = 0.0;
    static double prevY = 0.0;
    double totalKuadrat = 0.0;

    for (int i = 0; i < jumlah; i++) {
        double x = (double)(samples[i] >> 8) / 8388608.0;
        double y = x - prevX + 0.995 * prevY;
        prevX = x;
        prevY = y;
        totalKuadrat += y * y;
    }

    double rms = sqrt(totalKuadrat / jumlah);
    float dbfs = 20.0f * log10f((float)(rms > 0.000000001 ? rms : 0.000000001));

    // Konversi dBFS ke estimasi dB SPL (sensitivitas INMP441 -26 dBFS @ 94 dB SPL -> +118 dB)
    float dbSPL = dbfs + 118.0f;
    return constrain(dbSPL, 32.0f, 115.0f);
}

// ================= KONTROL STATUS & LED TIGA WARNA =================
void updateLedStatus(float db) {
    float tYellow = thresholdYellow;
    float tRed    = thresholdRed;
    static unsigned long quietTime = 0;

    if (db >= tRed) {
        if (dangerStartTime == 0) {
            dangerStartTime = millis();
        }
        currentDangerSeconds = (millis() - dangerStartTime) / 1000;
        quietTime = 0;

        digitalWrite(PIN_LED_MERAH, HIGH);
        digitalWrite(PIN_LED_KUNING, LOW);
        digitalWrite(PIN_LED_HIJAU, LOW);
        currentStatus = "danger";
    } else {
        // Jeda hening 2 detik sebelum mereset penghitung durasi bahaya
        if (dangerStartTime > 0) {
            if (quietTime == 0) quietTime = millis();
            if (millis() - quietTime >= 2000) {
                dangerStartTime = 0;
                currentDangerSeconds = 0;
                quietTime = 0;
            }
        } else {
            quietTime = 0;
        }

        if (db >= tYellow) {
            digitalWrite(PIN_LED_MERAH, LOW);
            digitalWrite(PIN_LED_KUNING, HIGH);
            digitalWrite(PIN_LED_HIJAU, LOW);
            currentStatus = "warning";
        } else {
            digitalWrite(PIN_LED_MERAH, LOW);
            digitalWrite(PIN_LED_KUNING, LOW);
            digitalWrite(PIN_LED_HIJAU, HIGH);
            currentStatus = "safe";
        }
    }
}

// ================= KONTROL ALARM BUZZER BERTAHAP (3 TINGKAT) =================
// TAHAP 1 (0-3 detik merah)  : Beep pendek 1x (200ms) sebagai peringatan awal
// TAHAP 2 (3-10 detik merah) : DIAM — memberi kesempatan kelas mengondisikan diri
// TAHAP 3 (>=10 detik merah) : Beep berulang (pip..pip..pip) + jeda 3,1 detik evaluasi
void updateBuzzer(bool isDanger, int dangerSec) {
    static unsigned long cycleStart = 0;
    static bool wasDanger = false;
    static bool initialBeepDone = false;

    auto setBuzzer = [](bool on) {
        if (on) {
            if (!isBuzzerActive) {
                digitalWrite(PIN_BUZZER, HIGH);
                isBuzzerActive = true;
            }
        } else {
            if (isBuzzerActive) {
                digitalWrite(PIN_BUZZER, LOW);
                isBuzzerActive = false;
                lastBuzzerOffTime = millis();
            }
        }
    };

    if (!isDanger) {
        if (wasDanger) {
            setBuzzer(false);
            wasDanger = false;
        }
        // Reset initialBeepDone hanya jika durasi bahaya benar-benar sudah direset
        if (dangerStartTime == 0) {
            initialBeepDone = false;
        }
        return;
    }

    unsigned long now = millis();
    if (!wasDanger) {
        cycleStart = now;
        wasDanger = true;
    }

    // TAHAP 1: Baru masuk merah (0-3 detik) -> Beep pendek 1x (200ms)
    if (dangerSec < 3) {
        if (!initialBeepDone) {
            if (now - cycleStart < 200) {
                setBuzzer(true);
            } else {
                setBuzzer(false);
                initialBeepDone = true;
            }
        } else {
            setBuzzer(false);
        }
        return;
    }

    // TAHAP 2: Merah bertahan 3-10 detik -> DIAM (evaluasi)
    if (dangerSec < 10) {
        setBuzzer(false);
        return;
    }

    // TAHAP 3: Merah konstan >= 10 detik -> Pip..pip..pip + jeda 3,1 detik
    unsigned long elapsed = (now - cycleStart) % 3600;
    bool beepOn = (elapsed < 100) || (elapsed >= 200 && elapsed < 300) || (elapsed >= 400 && elapsed < 500);
    setBuzzer(beepOn);
}

// ================= GAMBAR TAMPILAN OLED 1.3 INCH =================
void drawOledDisplay(float db) {
    char localClass[32];
    portENTER_CRITICAL(&dataMux);
    strncpy(localClass, classNameBuf, sizeof(localClass) - 1);
    localClass[sizeof(localClass) - 1] = '\0';
    portEXIT_CRITICAL(&dataMux);

    int httpStatus = lastHttpCode;
    float tRed = thresholdRed;

    oled.clearDisplay();
    oled.setTextColor(SH110X_WHITE);

    // 1. Header Bar: Nama Kelas + Status Koneksi Cloud
    oled.setTextSize(1);
    oled.setCursor(0, 0);
    String headerName = String(localClass);
    if (headerName.length() == 0 || headerName == "Ruang Kelas") headerName = "Pembda Hub";
    if (headerName.length() > 11) headerName = headerName.substring(0, 11);
    oled.print(headerName);

    oled.setCursor(78, 0);
    if (WiFi.status() != WL_CONNECTED) {
        oled.print("Offline");
    } else if (httpStatus == 200) {
        oled.print("Cloud OK");
    } else if (httpStatus != 0) {
        oled.printf("Err %d", httpStatus);
    } else {
        oled.print("Wifi On");
    }
    oled.drawFastHLine(0, 9, 128, SH110X_WHITE);

    // 2. HERO: Angka Utama Desibel
    char dbBuf[8];
    dtostrf(db, 4, 1, dbBuf);
    String sDb = String(dbBuf);
    sDb.trim();

    int startX = (sDb.length() > 4) ? 4 : 14;
    oled.setTextSize(3);
    oled.setCursor(startX, 13);
    oled.print(sDb);

    oled.setTextSize(2);
    oled.setCursor(startX + (sDb.length() * 18) + 4, 18);
    oled.print("dB");

    // 3. Status Badge
    if (currentStatus == "danger") {
        oled.fillRoundRect(24, 38, 80, 11, 2, SH110X_WHITE);
        oled.setTextColor(SH110X_BLACK, SH110X_WHITE);
        oled.setTextSize(1);
        if (currentDangerSeconds > 0) {
            oled.setCursor(28, 40);
            oled.printf("Ribut! %ds", currentDangerSeconds);
        } else {
            oled.setCursor(46, 40);
            oled.print("Ribut!");
        }
        oled.setTextColor(SH110X_WHITE);
    } else if (currentStatus == "warning") {
        oled.drawRoundRect(32, 38, 64, 11, 2, SH110X_WHITE);
        oled.setTextSize(1);
        oled.setCursor(46, 40);
        oled.print("Sedang");
    } else {
        oled.drawRoundRect(32, 38, 64, 11, 2, SH110X_WHITE);
        oled.setTextSize(1);
        oled.setCursor(52, 40);
        oled.print("Aman");
    }

    // 4. Bar Graph VU-Meter Dinamis (Skala 35 dB - 100 dB)
    oled.drawRect(0, 53, 128, 8, SH110X_WHITE);
    int barWidth = map(constrain((int)db, 35, 100), 35, 100, 0, 124);
    if (barWidth > 0) {
        oled.fillRect(2, 55, barWidth, 4, SH110X_WHITE);
    }
    int redMarkerX = map(constrain((int)tRed, 35, 100), 35, 100, 0, 124) + 2;
    oled.drawFastVLine(redMarkerX, 52, 10, SH110X_WHITE);

    oled.display();
}

// ================= KIRIM TELEMETRI KE CLOUD PEMBDAHUB =================
void sendTelemetry(float db, float peak, int dangerDuration) {
    if (WiFi.status() != WL_CONNECTED) {
        return;
    }

    WiFiClientSecure secureClient;
    secureClient.setInsecure();

    HTTPClient http;
    bool beginOk = false;
    if (String(SERVER_URL).startsWith("https")) {
        beginOk = http.begin(secureClient, SERVER_URL);
    } else {
        beginOk = http.begin(SERVER_URL);
    }

    if (!beginOk) {
        lastHttpCode = -1;
        return;
    }

    http.addHeader("Content-Type", "application/json");
    http.addHeader("Accept", "application/json");
    http.addHeader("X-Device-Token", DEVICE_TOKEN);
    http.setTimeout(5000);

    StaticJsonDocument<256> doc;
    doc["token"]           = DEVICE_TOKEN;
    doc["db"]              = roundf(db * 10.0f) / 10.0f;
    doc["peak_db"]         = roundf(peak * 10.0f) / 10.0f;
    doc["danger_duration"] = dangerDuration;
    doc["firmware"]        = FIRMWARE_VER;

    String jsonString;
    serializeJson(doc, jsonString);

    int httpCode = http.POST(jsonString);
    lastHttpCode = httpCode;
    Serial.printf("[Telemetri Core-0] Kirim %.1f dB (Bising: %ds) | HTTP: %d\n", db, dangerDuration, httpCode);

    if (httpCode == 200) {
        String response = http.getString();
        StaticJsonDocument<1024> resDoc;
        DeserializationError error = deserializeJson(resDoc, response);

        if (!error) {
            if (resDoc.containsKey("threshold_green"))    thresholdGreen    = resDoc["threshold_green"].as<float>();
            if (resDoc.containsKey("threshold_yellow"))   thresholdYellow   = resDoc["threshold_yellow"].as<float>();
            if (resDoc.containsKey("threshold_red"))      thresholdRed      = resDoc["threshold_red"].as<float>();
            if (resDoc.containsKey("calibration_offset")) calibrationOffset = resDoc["calibration_offset"].as<float>();
            if (resDoc.containsKey("alert_delay"))        alertDelaySeconds = resDoc["alert_delay"].as<int>();
            if (resDoc.containsKey("alert_sent"))         isAlertSent       = resDoc["alert_sent"].as<bool>();

            if (resDoc.containsKey("classroom")) {
                const char* cls = resDoc["classroom"] | "Ruang Kelas";
                portENTER_CRITICAL(&dataMux);
                strncpy(classNameBuf, cls, sizeof(classNameBuf) - 1);
                classNameBuf[sizeof(classNameBuf) - 1] = '\0';
                portEXIT_CRITICAL(&dataMux);
            }
        } else {
            Serial.printf("[Telemetri Core-0] JSON Parse Error: %s\n", error.c_str());
        }
    } else if (httpCode == 401 || httpCode == 404) {
        Serial.println("[Telemetri Core-0] PERINGATAN: Token alat tidak valid/tidak terdaftar di server!");
    } else if (httpCode < 0) {
        Serial.printf("[Telemetri Core-0] Koneksi gagal: %s\n", http.errorToString(httpCode).c_str());
    }

    http.end();
}

// ================= BACKGROUND TASK DI CORE 0 =================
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
            float sDb = sharedRawDb;
            float sPeak = sharedRawPeak;
            int sDur = sharedDangerSec;
            portEXIT_CRITICAL(&dataMux);
            sendTelemetry(sDb, sPeak, sDur);
        }

        if (WiFi.status() != WL_CONNECTED) {
            static unsigned long lastReconnect = 0;
            if (now - lastReconnect >= 10000) {
                lastReconnect = now;
                Serial.println("[WiFi Background] Mencoba menyambung ulang...");
                WiFi.reconnect();
            }
        }

        vTaskDelay(pdMS_TO_TICKS(100));
    }
}

// ================= DIAGNOSTIK SERIAL MONITOR =================
void handleSerialCommands() {
    if (!Serial.available()) return;
    String cmd = Serial.readStringUntil('\n');
    cmd.trim();
    cmd.toUpperCase();

    if (cmd == "STATUS") {
        Serial.println("\n=== STATUS PEMBDA NOISE MONITOR ===");
        Serial.printf("Firmware   : %s\n", FIRMWARE_VER);
        Serial.printf("Server URL : %s\n", SERVER_URL);
        Serial.printf("WiFi       : %s (%s)\n",
            WiFi.status() == WL_CONNECTED ? "TERHUBUNG" : "TERPUTUS",
            WiFi.status() == WL_CONNECTED ? WiFi.localIP().toString().c_str() : "-");
        Serial.printf("HTTP Code  : %d\n", lastHttpCode);
        Serial.printf("dB Tampil  : %.1f dB (Raw: %.1f, Offset: %.1f)\n", currentDb, rawDb, calibrationOffset);
        Serial.printf("Ambang     : Hijau<%.0f | Kuning>=%.0f | Merah>=%.0f | Delay=%ds\n",
            thresholdGreen, thresholdYellow, thresholdRed, alertDelaySeconds);
        Serial.println("=====================================\n");
    } else if (cmd == "TEST") {
        Serial.println("[Serial] Memicu pengiriman telemetri langsung ke server...");
        requestImmediateTelemetry = true;
    } else if (cmd == "HELP") {
        Serial.println("Perintah Serial: STATUS | TEST | HELP");
    }
}

// ================= SETUP UTAMA =================
void setup() {
    Serial.begin(115200);
    Serial.println("\n[BOOT] Memulai Pembda Noise Control v" + String(FIRMWARE_VER));

    pinMode(PIN_LED_HIJAU, OUTPUT);
    pinMode(PIN_LED_KUNING, OUTPUT);
    pinMode(PIN_LED_MERAH, OUTPUT);
    pinMode(PIN_BUZZER, OUTPUT);

    digitalWrite(PIN_LED_HIJAU, LOW);
    digitalWrite(PIN_LED_KUNING, LOW);
    digitalWrite(PIN_LED_MERAH, LOW);
    digitalWrite(PIN_BUZZER, LOW);

    // Self-Test Berurutan (Anti-Brownout)
    digitalWrite(PIN_LED_HIJAU, HIGH);  delay(100); digitalWrite(PIN_LED_HIJAU, LOW);
    digitalWrite(PIN_LED_KUNING, HIGH); delay(100); digitalWrite(PIN_LED_KUNING, LOW);
    digitalWrite(PIN_LED_MERAH, HIGH);  delay(100); digitalWrite(PIN_LED_MERAH, LOW);
    digitalWrite(PIN_BUZZER, HIGH);     delay(80);  digitalWrite(PIN_BUZZER, LOW);

    Wire.begin(21, 22);
    Wire.setClock(400000);
    delay(100);

    if (!oled.begin(0x3C, true)) {
        Serial.println("[OLED] Inisialisasi OLED gagal! Periksa SDA(21)/SCL(22).");
    }

    oled.setContrast(255);
    oled.clearDisplay();
    oled.setTextColor(SH110X_WHITE);
    oled.setTextSize(1);
    oled.setCursor(8, 20);
    oled.println("PEMBDA NOISE MONITOR");
    oled.setCursor(18, 38);
    oled.println("Menghubungkan...");
    oled.display();

    setupI2S();

    WiFi.mode(WIFI_STA);
    WiFi.setAutoReconnect(true);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
    Serial.printf("[WiFi] Menghubungkan ke: %s ", WIFI_SSID);

    int wifiRetry = 0;
    while (WiFi.status() != WL_CONNECTED && wifiRetry < 15) {
        delay(300);
        Serial.print(".");
        wifiRetry++;
    }

    if (WiFi.status() == WL_CONNECTED) {
        Serial.printf("\n[WiFi] Terhubung! IP: %s\n", WiFi.localIP().toString().c_str());
    } else {
        Serial.println("\n[WiFi] Belum tersambung (lanjut reconnect otomatis di Core 0).");
    }

    xTaskCreatePinnedToCore(
        telemetryTask,
        "TelemetryTask",
        8192,
        NULL,
        1,
        &telemetryTaskHandle,
        0
    );

    digitalWrite(PIN_LED_HIJAU, HIGH);
    Serial.println("[READY] Ketik STATUS atau TEST di Serial Monitor untuk diagnostik.");
}

// ================= LOOP UTAMA (CORE 1: REAL-TIME SENSOR & OLED) =================
void loop() {
    handleSerialCommands();

    // 1. Baca desibel suara — abaikan saat buzzer sedang bunyi (+200ms gema) agar tidak memicu diri sendiri
    unsigned long now = millis();
    bool buzzerEchoWindow = isBuzzerActive || (lastBuzzerOffTime > 0 && (now - lastBuzzerOffTime < 200));

    if (!buzzerEchoWindow) {
        float measuredRaw = readNoiseLevel();
        float faktor = (measuredRaw > rawDb) ? 0.60f : 0.22f;
        rawDb += faktor * (measuredRaw - rawDb);

        if (measuredRaw > rawPeakDb) {
            rawPeakDb = measuredRaw;
        } else {
            rawPeakDb = rawPeakDb * 0.985f;
        }
    }

    // Terapkan calibrationOffset dari server agar tampilan OLED & LED sama persis dengan Dashboard
    currentDb = constrain(rawDb + calibrationOffset, 25.0f, 130.0f);
    peakDb    = constrain(rawPeakDb + calibrationOffset, currentDb, 130.0f);

    // 2. Kendalikan LED & Buzzer Bertahap
    updateLedStatus(currentDb);
    updateBuzzer(currentStatus == "danger", currentDangerSeconds);

    // 3. Update data bersama ke Core 0 secara thread-safe
    portENTER_CRITICAL(&dataMux);
    sharedRawDb     = rawDb;
    sharedRawPeak   = rawPeakDb;
    sharedDangerSec = currentDangerSeconds;
    portEXIT_CRITICAL(&dataMux);

    // Picu kirim instan saat durasi bising konstan baru mencapai target alertDelaySeconds
    static bool prevSustained = false;
    bool isSustained = (currentStatus == "danger" && currentDangerSeconds >= alertDelaySeconds);
    if (isSustained && !prevSustained) {
        requestImmediateTelemetry = true;
    }
    prevSustained = isSustained;

    // 4. Render Layar OLED (~25 FPS)
    static unsigned long lastDisp = 0;
    if (now - lastDisp >= 40) {
        lastDisp = now;
        drawOledDisplay(currentDb);
    }

    delay(2);
}
