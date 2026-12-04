/* =========================================================================================
 * PEMBDA NOISE CONTROL & CLASSROOM MONITORING SYSTEM (v1.5.0-PRO - MAX9814)
 * Microcontroller : ESP32 (ESP-WROOM-32 / NodeMCU-32S)
 * Sensor Audio    : MAX9814 (Analog Microphone Amplifier with AGC)
 * Display         : OLED 1.3" I2C (SH1106, Address 0x3C via Adafruit_SH110X)
 * Indikator LED   : Hijau (18), Kuning (19), Merah (23)
 * Buzzer Alarm    : Active Buzzer (GPIO 4)
 * Cloud Server    : https://perguruanpembda.com/noisecontrol
 * =========================================================================================
 * PIN HARDWARE:
 * 1. Sensor Suara MAX9814 (Analog ADC1 - Wajib ADC1 karena ADC2 bentrok dengan WiFi):
 *    - VDD  -> 3.3V ESP32 (JANGAN 5V agar sinyal OUT aman untuk ADC 3.3V ESP32)
 *    - GND  -> GND ESP32
 *    - OUT  -> GPIO 34 (ADC1_CH6)
 *    - GAIN -> 3.3V (40 dB, direkomendasikan untuk ruang kelas) atau GND (50 dB)
 *    - AR   -> Tidak perlu dihubungkan (biarkan mengambang)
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
const char* FIRMWARE_VER  = "1.5.0-PRO-MAX9814";

// ================= PIN MAPPING =================
#define MIC_ADC_PIN     34   // Pin OUT MAX9814 -> GPIO 34 (ADC1_CH6, aman saat WiFi aktif)

#define PIN_LED_HIJAU   18   // LED Hijau  (Aman)
#define PIN_LED_KUNING  19   // LED Kuning (Sedikit Ribut)
#define PIN_LED_MERAH   23   // LED Merah  (Terlalu Ribut)
#define PIN_BUZZER      4    // Pin Buzzer Alarm (GPIO 4)

// Inisialisasi Layar OLED SH1106 (128x64 I2C)
Adafruit_SH1106G oled(128, 64, &Wire, -1);

// Ambang Batas Desibel Suara, Kalibrasi & Durasi Bising Konstan (Otomatis Sync OTA dari Server)
volatile float thresholdGreen    = 55.0f; // < thresholdYellow : AMAN (LED Hijau)
volatile float thresholdYellow   = 65.0f; // >= thresholdYellow : SEDANG (LED Kuning)
volatile float thresholdRed      = 80.0f; // >= thresholdRed : BAHAYA (LED Merah + Buzzer)
volatile float calibrationOffset = 0.0f;  // Offset kalibrasi dari server (dB)
volatile int   alertDelaySeconds = 30;    // Durasi bising konstan sebelum kirim WhatsApp

// Pelacak Durasi Bising Konstan (Filter Anti-False Alarm Dentuman Sesaat)
unsigned long dangerStartTime = 0;
int currentDangerSeconds = 0;

// Pelacak Buzzer agar suara buzzer sendiri tidak ikut terukur oleh mikrofon MAX9814
bool isBuzzerActive = false;
unsigned long lastBuzzerOffTime = 0;

// Variabel Antar-Core (FreeRTOS Dual Core Async Telemetry + Spinlock Mutex)
portMUX_TYPE dataMux = portMUX_INITIALIZER_UNLOCKED;
volatile float sharedRawDb               = 45.0f;
volatile float sharedRawPeak             = 45.0f;
volatile int   sharedDangerSec           = 0;
volatile bool  requestImmediateTelemetry = false;
volatile int   lastHttpCode              = 0;
volatile bool  isAlertSent               = false;
char classNameBuf[32]                    = "Ruang Kelas";
TaskHandle_t telemetryTaskHandle         = NULL;

// Buffer Sampling Analog MAX9814
#define ADC_SAMPLES 256
float sampleMv[ADC_SAMPLES];

// State Audio
float rawDb        = 45.0f;
float rawPeakDb    = 45.0f;
float currentDb    = 45.0f;
float peakDb       = 45.0f;
String currentStatus = "safe";

// ================= SETUP ADC MAX9814 =================
void setupMicADC() {
    analogReadResolution(12); // Resolusi 12-bit (0 - 4095)
    analogSetPinAttenuation(MIC_ADC_PIN, ADC_11db); // Rentang pembacaan penuh ~0 - 3100 mV
    pinMode(MIC_ADC_PIN, INPUT);
}

// ================= BACA SUARA MAX9814 & HITUNG DESIBEL (RMS mV) =================
float readNoiseLevel() {
    double sumMv = 0.0;

    // Ambil 256 sampel dalam ~25 ms (~10 kHz) menggunakan kalibrasi mV bawaan ESP32
    for (int i = 0; i < ADC_SAMPLES; i++) {
        float mv = (float)analogReadMilliVolts(MIC_ADC_PIN);
        sampleMv[i] = mv;
        sumMv += mv;
        delayMicroseconds(80);
    }

    // Hitung DC bias aktual MAX9814 (~1250 mV) lalu hitung AC RMS murni
    double meanMv = sumMv / ADC_SAMPLES;
    double sumSq = 0.0;
    for (int i = 0; i < ADC_SAMPLES; i++) {
        double ac = sampleMv[i] - meanMv;
        sumSq += ac * ac;
    }

    double rmsMv = sqrt(sumSq / ADC_SAMPLES);
    if (rmsMv < 1.0) rmsMv = 1.0;

    // Konversi RMS (mV) ke estimasi dB SPL untuk MAX9814 (Gain 40-50 dB)
    // Hening ~3-10 mV (39-50 dB) | Bicara ~35-100 mV (61-70 dB) | Ribut ~300-700 mV (80-87 dB)
    float dbSPL = 20.0f * log10f((float)rmsMv) + 30.0f;
    return constrain(dbSPL, 32.0f, 115.0f);
}

// ================= KONTROL STATUS & LED TIGA WARNA (HIJAU, KUNING, MERAH) =================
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

    if (dangerSec < 10) {
        setBuzzer(false);
        return;
    }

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
        }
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
        Serial.println("\n=== STATUS PEMBDA NOISE MONITOR (MAX9814) ===");
        Serial.printf("Firmware   : %s\n", FIRMWARE_VER);
        Serial.printf("Server URL : %s\n", SERVER_URL);
        Serial.printf("WiFi       : %s (%s)\n",
            WiFi.status() == WL_CONNECTED ? "TERHUBUNG" : "TERPUTUS",
            WiFi.status() == WL_CONNECTED ? WiFi.localIP().toString().c_str() : "-");
        Serial.printf("HTTP Code  : %d\n", lastHttpCode);
        Serial.printf("ADC Pin    : GPIO %d (%d mV)\n", MIC_ADC_PIN, analogReadMilliVolts(MIC_ADC_PIN));
        Serial.printf("dB Tampil  : %.1f dB (Raw: %.1f, Offset: %.1f)\n", currentDb, rawDb, calibrationOffset);
        Serial.printf("Ambang     : Hijau<%.0f | Kuning>=%.0f | Merah>=%.0f | Delay=%ds\n",
            thresholdGreen, thresholdYellow, thresholdRed, alertDelaySeconds);
        Serial.println("===============================================\n");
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
    Serial.println("\n[BOOT] Memulai Pembda Noise Control " + String(FIRMWARE_VER));

    pinMode(PIN_LED_HIJAU, OUTPUT);
    pinMode(PIN_LED_KUNING, OUTPUT);
    pinMode(PIN_LED_MERAH, OUTPUT);
    pinMode(PIN_BUZZER, OUTPUT);

    digitalWrite(PIN_LED_HIJAU, LOW);
    digitalWrite(PIN_LED_KUNING, LOW);
    digitalWrite(PIN_LED_MERAH, LOW);
    digitalWrite(PIN_BUZZER, LOW);

    // Self-Test LED Hijau -> Kuning -> Merah -> Buzzer
    digitalWrite(PIN_LED_HIJAU, HIGH);  delay(150); digitalWrite(PIN_LED_HIJAU, LOW);
    digitalWrite(PIN_LED_KUNING, HIGH); delay(150); digitalWrite(PIN_LED_KUNING, LOW);
    digitalWrite(PIN_LED_MERAH, HIGH);  delay(150); digitalWrite(PIN_LED_MERAH, LOW);
    digitalWrite(PIN_BUZZER, HIGH);     delay(80);  digitalWrite(PIN_BUZZER, LOW);

    Wire.begin(21, 22);
    Wire.setClock(400000);
    delay(100);

    if (!oled.begin(0x3C, true)) {
        Serial.println("[OLED] Inisialisasi OLED gagal!");
    }

    oled.setContrast(255);
    oled.clearDisplay();
    oled.setTextColor(SH110X_WHITE);
    oled.setTextSize(1);
    oled.setCursor(8, 20);
    oled.println("PEMBDA NOISE MONITOR");
    oled.setCursor(18, 38);
    oled.println("MAX9814 Ready...");
    oled.display();

    setupMicADC();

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

    xTaskCreatePinnedToCore(telemetryTask, "TelemetryTask", 8192, NULL, 1, &telemetryTaskHandle, 0);
    digitalWrite(PIN_LED_HIJAU, HIGH);
    Serial.println("[READY] Ketik STATUS atau TEST di Serial Monitor untuk diagnostik.");
}

// ================= LOOP UTAMA (CORE 1: REAL-TIME SENSOR & OLED) =================
void loop() {
    handleSerialCommands();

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

    currentDb = constrain(rawDb + calibrationOffset, 25.0f, 130.0f);
    peakDb    = constrain(rawPeakDb + calibrationOffset, currentDb, 130.0f);

    updateLedStatus(currentDb);
    updateBuzzer(currentStatus == "danger", currentDangerSeconds);

    portENTER_CRITICAL(&dataMux);
    sharedRawDb     = rawDb;
    sharedRawPeak   = rawPeakDb;
    sharedDangerSec = currentDangerSeconds;
    portEXIT_CRITICAL(&dataMux);

    static bool prevSustained = false;
    bool isSustained = (currentStatus == "danger" && currentDangerSeconds >= alertDelaySeconds);
    if (isSustained && !prevSustained) {
        requestImmediateTelemetry = true;
    }
    prevSustained = isSustained;

    static unsigned long lastDisp = 0;
    if (now - lastDisp >= 40) {
        lastDisp = now;
        drawOledDisplay(currentDb);
    }

    delay(2);
}
