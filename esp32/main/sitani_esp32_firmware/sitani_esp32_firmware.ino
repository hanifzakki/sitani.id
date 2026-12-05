/**
 * ==============================================================================
 * SITANI.ID: SMART COFFEE PLANTATION IoT HEAD UNIT FIRMWARE
 * ------------------------------------------------------------------------------
 * Hardware:
 *   - ESP32 Development Board (ESP-WROOM-32)
 *   - Soil 7-in-1 RS485 Sensor (Moisture, Temp, EC, pH, N, P, K)
 *   - RS485 Transceiver (MAX485): RX2 GPIO 16, TX2 GPIO 17, DE/RE GPIO 4
 *   - RTC Module DS3231 I2C: SDA GPIO 21, SCL GPIO 22
 *   - LCD 20x4 I2C Module   : SDA GPIO 21, SCL GPIO 22 (Paralel I2C, addr 0x27 atau 0x3F)
 *   - Tombol Layar LCD      : GPIO 23 ke GND (Internal Pull-Up, debounce 50ms, auto-sleep 30s)
 *   - Relay Modul Pompa     : GPIO 5 (Active HIGH, Fail-safe boot protection)
 *   - Dual OTA Partition support with local SHA-256 integrity verification
 * ------------------------------------------------------------------------------
 * Library yang dibutuhkan (install via Arduino Library Manager):
 *   - PubSubClient       by Nick O'Leary
 *   - ArduinoJson        by Benoit Blanchon
 *   - RTClib             by Adafruit
 *   - ModbusMaster       by Doc Walker
 *   - LiquidCrystal_I2C  by Frank de Brabander / Marco Schwartz
 * ==============================================================================
 */

#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <PubSubClient.h>
#include <ArduinoJson.h>
#include <Wire.h>
#include <RTClib.h>
#include <HTTPClient.h>
#include <Update.h>
#include <ModbusMaster.h>          // ← Library Modbus RTU
#include <LiquidCrystal_I2C.h>     // ← Library LCD 20x4 I2C
#include <Preferences.h>           // ← Penyimpanan jadwal di Flash NVS
#include <LittleFS.h>              // ← Penyimpanan log sensor offline (Store-and-Forward)
#include <time.h>
#include "mbedtls/sha256.h"

// -----------------------------------------------------------------------------
// KONFIGURASI PERANGKAT & JARINGAN
// -----------------------------------------------------------------------------
#define FIRMWARE_VERSION     "v1.9.3"
#define DEVICE_ID            "SITANI-01"
#define PLANTATION_TOPIC_PFX "sitani/kebun1"

// Kredensial WiFi Utama (SITANI.ID) & Cadangan (Dito) untuk Keamanan OTA
const char* WIFI_SSID_PRIMARY   = "SITANI.ID";
const char* WIFI_PASS_PRIMARY   = "sitani2026";

const char* WIFI_SSID_FALLBACK  = "Dito";
const char* WIFI_PASS_FALLBACK  = "123456789";

const char* MQTT_BROKER   = "217.216.146.43"; // IP Publik VPS SITANI.ID
const int   MQTT_PORT     = 1883;
const char* MQTT_USER     = "sitani_device";
const char* MQTT_PASS     = "device_secure_token";

// -----------------------------------------------------------------------------
// PIN ASSIGNMENTS & SETTINGS
// -----------------------------------------------------------------------------
#define PIN_RELAY_PUMP     5    // Pin Relay Pompa di GPIO 5
#define RELAY_ACTIVE_LEVEL HIGH // Active HIGH (digitalWrite HIGH = Relay ON,  LED indikator hidup)
#define RELAY_SAFE_LEVEL   LOW  // Safe LOW    (digitalWrite LOW  = Relay OFF, LED indikator mati)

#define PIN_RS485_RX       16   // RO  → GPIO 16 (RX2)
#define PIN_RS485_TX       17   // DI  → GPIO 17 (TX2)
#define PIN_RS485_DERE     4    // DE & RE dijumper → GPIO 4

#define PIN_I2C_SDA        21   // I2C SDA (RTC DS3231 & LCD 20x4)
#define PIN_I2C_SCL        22   // I2C SCL (RTC DS3231 & LCD 20x4)
// #define PIN_BUTTON_LCD     23   // Tombol Push Button Layar (Kaki 1 -> GPIO 23, Kaki 2 -> GND) - DISABLED: LCD permanen ON

#define MODBUS_SLAVE_ID    1    // Slave ID sensor (default pabrikan = 1)
#define MODBUS_BAUDRATE    4800 // Baudrate sensor (uji coba confirmed 4800)

#define MAX_PUMP_DURATION_SEC 3600  // 60 menit batas maksimal fail-safe hardware

// -----------------------------------------------------------------------------
// GLOBAL OBJECTS & STATE
// -----------------------------------------------------------------------------
WiFiClient          espClient;
PubSubClient        mqttClient(espClient);
RTC_DS3231          rtc;
LiquidCrystal_I2C   lcd(0x27, 20, 4); // Default 0x27 (Auto-detect ke 0x3F saat setup)
HardwareSerial      RS485Serial(2);   // UART2: RX=16, TX=17
ModbusMaster        node;              // Instance ModbusMaster

// Status Pompa & Timer Fail-Safe
bool          pumpState       = false;
unsigned long pumpStartTime   = 0;
unsigned long pumpDurationSec = 0;

// Status & Timer LCD 20x4 (Always ON + Auto-Recovery dari EMI Relay)
bool          lcdBacklightOn        = true;
uint8_t       lcdDetectedAddr       = 0x27;
unsigned long pendingLcdRecoverAt   = 0;
unsigned long lastStatusHeartbeatAt = 0;
unsigned long wifiDisconnectedSince = 0;
bool          wifiHardResetDone     = false;
const unsigned long HEARTBEAT_INTERVAL_MS = 30000; // Kirim status WiFi/IP tiap 30 dtk
bool          wifiTryPrimaryNext    = false;

// Telemetri interval & non-blocking reconnect timers (millis)
const unsigned long SENSOR_READ_INTERVAL_MS   = 30000;  // Baca sensor lokal tiap 30 detik (LCD & Proteksi Tanah)
const unsigned long TELEMETRY_LOG_INTERVAL_MS = 300000; // Kirim / simpan grafik tiap 5 menit (hemat memori)
unsigned long lastTelemetryLog     = 0;
bool          firstReadingPublished= false;
unsigned long lastMqttReconnectTry = 0;
unsigned long lastWiFiReconnectTry = 0;
unsigned long lastRtcNtpSync       = 0;
const unsigned long RECONNECT_INTERVAL_MS = 5000; // Coba reconnect tiap 5 detik non-blocking

// FreeRTOS Task Handle & sinkronisasi data sensor Core 0 -> Core 1
TaskHandle_t sensorTaskHandle = NULL;
portMUX_TYPE soilMux = portMUX_INITIALIZER_UNLOCKED;

// RTC & Storage Status
bool        rtcReady      = false;
bool        littleFsReady = false;
Preferences prefs;

// Penyimpanan Jadwal Siram Offline (NVS Flash + RTC DS3231)
#define MAX_SCHEDULES 10
struct IrrigSchedule {
  uint8_t  hour;
  uint8_t  minute;
  uint16_t durationMin;
  bool     active;
};
IrrigSchedule savedSchedules[MAX_SCHEDULES];
uint8_t       savedScheduleCount    = 0;
float         soilThreshold         = 45.0f;
bool          autoIrrigationEnabled = true;
int32_t       lastSchedMinuteKey    = -1;

// Ring Buffer Offline LittleFS (max 2 x 60 KB = ~120 KB, aman ~7 hari interval 5 menit)
const char* OFFLINE_CURR_PATH = "/log_curr.jsonl";
const char* OFFLINE_PREV_PATH = "/log_prev.jsonl";
const size_t OFFLINE_MAX_FILE_BYTES = 61440;

// Struktur Data Hasil Sensor
struct SoilData {
  float moisture;      // % VWC
  float temperature;   // °C
  float ec;            // µS/cm
  float ph;            // pH
  float nitrogen;      // mg/kg
  float phosphorus;    // mg/kg
  float potassium;     // mg/kg
  bool  valid;
};

// Cache data sensor terbaru untuk LCD, MQTT, dan proteksi jadwal
SoilData lastSoilData   = {0, 0, 0, 0, 0, 0, 0, false};
SoilData pendingLogData = {0, 0, 0, 0, 0, 0, 0, false};
volatile bool hasFreshSoilRead = false;

// -----------------------------------------------------------------------------
// PROTOTIPE FUNGSI
// -----------------------------------------------------------------------------
void     setupRelaySafe();
void     i2cRecoverBus();
void     recoverLCD();
void     setLcdScreen(bool turnOn);
void     initLCD();
void     updateLCDDisplay();
void     maintainWiFiNonBlocking();
void     publishStatusHeartbeat(bool syncSchedule);
void     initOfflineStorage();
void     syncRTCWithNTP();
void     loadSchedulesFromNVS();
void     saveSchedulesToNVS();
void     checkOfflineSchedule();
void     saveOfflineSensorLog(const SoilData& data, const String& isoTs);
void     flushOfflineLogs();
void     turnPump(bool state, unsigned long durationSec = 0, const char* trigger = "MANUAL");
void     checkPumpFailSafeTimer();
SoilData readSoilSensorModbus();
bool     publishSensorPayload(const SoilData& data, const String& isoTs);
void     publishPumpStatus(const char* trigger);
void     connectWiFi();
void     connectMQTT();
void     mqttCallback(char* topic, byte* payload, unsigned int length);
void     handlePumpCommand(const JsonDocument& doc);
void     handleScheduleCommand(const JsonDocument& doc);
void     handleOTACommand(const JsonDocument& doc);
void     executeOTA(const char* fileUrl, const char* expectedSha256);
String   getISOTimestamp();

// =============================================================================
// CALLBACK RS485: KONTROL PIN DE/RE MAX485
// =============================================================================
// Dipanggil otomatis oleh ModbusMaster sebelum mengirim frame request
void preTransmission() {
  digitalWrite(PIN_RS485_DERE, HIGH); // Mode TRANSMIT
}

// Dipanggil otomatis oleh ModbusMaster setelah selesai mengirim frame request
void postTransmission() {
  digitalWrite(PIN_RS485_DERE, LOW);  // Mode RECEIVE
}

// =============================================================================
// SETUP
// =============================================================================
void setup() {
  Serial.begin(115200);
  delay(500);
  Serial.println("\n[SITANI.ID] Initializing Coffee Plantation Head Unit...");
  Serial.printf("[SITANI.ID] Firmware Version: %s\n", FIRMWARE_VERSION);

  // 1. FAIL-SAFE PERTAMA: Relay pompa ke posisi aman (MATI) sebelum inisialisasi lain
  setupRelaySafe();

  // 2. Inisialisasi I2C RTC DS3231 + timeout anti-hang 50ms
  Wire.begin(PIN_I2C_SDA, PIN_I2C_SCL);
  Wire.setTimeOut(50);
  if (!rtc.begin()) {
    rtcReady = false;
    Serial.println("[RTC] Warning: DS3231 tidak terdeteksi! Menggunakan timer internal.");
  } else {
    rtcReady = true;
    Serial.println("[RTC] DS3231 siap.");
    if (rtc.lostPower()) {
      rtc.adjust(DateTime(F(__DATE__), F(__TIME__)));
    }
  }

  // 3. Inisialisasi LCD 20x4 I2C, LittleFS Offline Buffer, & NVS Jadwal
  initLCD();
  initOfflineStorage();
  loadSchedulesFromNVS();

  // 4. Inisialisasi RS485 + ModbusMaster untuk Sensor Soil 7-in-1
  pinMode(PIN_RS485_DERE, OUTPUT);
  digitalWrite(PIN_RS485_DERE, LOW); // Default: mode Receive

  RS485Serial.begin(MODBUS_BAUDRATE, SERIAL_8N1, PIN_RS485_RX, PIN_RS485_TX);

  node.begin(MODBUS_SLAVE_ID, RS485Serial);
  node.preTransmission(preTransmission);   // Daftarkan callback DE/RE HIGH
  node.postTransmission(postTransmission); // Daftarkan callback DE/RE LOW

  Serial.printf("[RS485] ModbusMaster siap. Baudrate: %d, Slave ID: %d\n",
                MODBUS_BAUDRATE, MODBUS_SLAVE_ID);
  Serial.println("[RS485] Pins: RX=GPIO16, TX=GPIO17, DE/RE=GPIO4");

  // 5. Inisialisasi Jaringan WiFi & MQTT
  connectWiFi();
  mqttClient.setServer(MQTT_BROKER, MQTT_PORT);
  mqttClient.setCallback(mqttCallback);
  mqttClient.setBufferSize(2048);

  // 6. Sinkronisasi NTP UTC ke RTC DS3231 (RTC simpan UTC, konversi WIB saat pakai)
  configTime(0, 0, "pool.ntp.org", "time.google.com");
  if (WiFi.status() == WL_CONNECTED) {
    syncRTCWithNTP();
  }

  // 7. Jalankan FreeRTOS Task untuk Sensor di Core 0 (Dedicated Core, murni RS485)
  xTaskCreatePinnedToCore(
    sensorTask,
    "SensorTask",
    4096,
    NULL,
    1,
    &sensorTaskHandle,
    0
  );

  Serial.println("[SITANI.ID] Setup selesai. Sensor Task (30s) berjalan di Core 0 (FreeRTOS).");
}

// =============================================================================
// MAIN LOOP & FREERTOS ARCHITECTURE
// =============================================================================
// Task Sensor berjalan di Core 0 (khusus baca RS485 tanpa mengakses Wire/MQTT)
void sensorTask(void* pvParameters) {
  for (;;) {
    SoilData soil = readSoilSensorModbus();
    if (soil.valid) {
      portENTER_CRITICAL(&soilMux);
      pendingLogData = soil;
      hasFreshSoilRead = true;
      portEXIT_CRITICAL(&soilMux);
    }
    vTaskDelay(pdMS_TO_TICKS(SENSOR_READ_INTERVAL_MS));
  }
}

void loop() {
  unsigned long now = millis();

  // A. Ambil data sensor terbaru dari Core 0 secara thread-safe
  if (hasFreshSoilRead) {
    SoilData localCopy;
    portENTER_CRITICAL(&soilMux);
    localCopy = pendingLogData;
    hasFreshSoilRead = false;
    portEXIT_CRITICAL(&soilMux);

    lastSoilData = localCopy;
    updateLCDDisplay();

    // Kirim / Simpan untuk grafik tiap 5 menit (atau langsung 1x saat baru boot)
    if (!firstReadingPublished || (now - lastTelemetryLog >= TELEMETRY_LOG_INTERVAL_MS)) {
      lastTelemetryLog = now;
      firstReadingPublished = true;
      String ts = getISOTimestamp();
      if (WiFi.status() == WL_CONNECTED && mqttClient.connected()) {
        if (!publishSensorPayload(lastSoilData, ts)) {
          saveOfflineSensorLog(lastSoilData, ts);
        }
      } else {
        saveOfflineSensorLog(lastSoilData, ts);
      }
    }
  }

  // B. Pertahankan koneksi WiFi 100% non-blocking + Auto-Recovery bila radio macet kena EMI
  if (WiFi.status() != WL_CONNECTED) {
    if (wifiDisconnectedSince == 0) {
      wifiDisconnectedSince = now;
      wifiHardResetDone = false;
    }
    // Jika 60 detik gagal konek, reset radio WiFi STA bersih
    if (!wifiHardResetDone && (now - wifiDisconnectedSince >= 60000UL)) {
      wifiHardResetDone = true;
      Serial.println("[WiFi] Radio recovery reset...");
      WiFi.disconnect(true, true);
      delay(100);
      WiFi.mode(WIFI_STA);
      lastWiFiReconnectTry = 0;
    }
    // Jika 3 menit tidak bisa konek dan pompa mati, auto-restart ESP32 agar tidak perlu cabut-colok manual
    if (!pumpState && (now - wifiDisconnectedSince >= 180000UL)) {
      Serial.println("[WiFi] Offline > 3 menit, auto-restart ESP32 untuk pemulihan jaringan...");
      delay(200);
      ESP.restart();
    }
    maintainWiFiNonBlocking();
  } else {
    wifiDisconnectedSince = 0;
    wifiHardResetDone = false;
    // Sinkronisasi RTC dengan NTP tiap 6 jam sekali saat online
    if (lastRtcNtpSync == 0 || (now - lastRtcNtpSync >= 21600000UL)) {
      syncRTCWithNTP();
    }

    // C. Pertahankan koneksi MQTT non-blocking (millis)
    if (!mqttClient.connected()) {
      if (now - lastMqttReconnectTry >= RECONNECT_INTERVAL_MS) {
        lastMqttReconnectTry = now;
        connectMQTT();
      }
    } else {
      // Prioritas Utama: mqttClient.loop() agar perintah ON/OFF relay diterima INSTAN!
      mqttClient.loop();

      // Kirim heartbeat ringan setiap 30 detik agar status WiFi/RSSI/IP di dashboard selalu ONLINE
      if (now - lastStatusHeartbeatAt >= HEARTBEAT_INTERVAL_MS) {
        lastStatusHeartbeatAt = now;
        publishStatusHeartbeat(false);
      }

      // Kirim bertahap antrean log sensor offline jika ada
      flushOfflineLogs();
    }
  }

  // D. Fail-Safe Timer Pompa (non-blocking millis, diperiksa setiap putaran loop)
  checkPumpFailSafeTimer();

  // E. Eksekutor Jadwal Offline via RTC DS3231 + Proteksi Sensor Tanah (saat MQTT offline)
  checkOfflineSchedule();

  // F. Pemulihan Otomatis LCD setelah lonjakan relay/pompa mereda (atasi EMI kotak-kotak)
  if (pendingLcdRecoverAt > 0 && now >= pendingLcdRecoverAt) {
    pendingLcdRecoverAt = 0;
    recoverLCD();
  }

  // G. Refresh Layar LCD setiap 1 detik (LCD permanen ON)
  static unsigned long lastLcdRefresh = 0;
  if (now - lastLcdRefresh >= 1000) {
    lastLcdRefresh = now;
    updateLCDDisplay();
  }

  // yield ke RTOS scheduler sebentar agar WDT tidak trigger
  vTaskDelay(pdMS_TO_TICKS(5));
}

// =============================================================================
// MANAJEMEN RELAY & FAIL-SAFE POMPA (GPIO 5)
// =============================================================================
void setupRelaySafe() {
  pinMode(PIN_RELAY_PUMP, OUTPUT);
  digitalWrite(PIN_RELAY_PUMP, RELAY_SAFE_LEVEL); // Pastikan OFF diawal
  pumpState       = false;
  pumpDurationSec = 0;
  pumpStartTime   = 0;

  // Tes cetik relay 1x saat boot untuk verifikasi hardware berfungsi
  Serial.println("[Relay] Testing relay klik saat booting...");
  digitalWrite(PIN_RELAY_PUMP, RELAY_ACTIVE_LEVEL); // Cetik ON
  delay(1000);
  digitalWrite(PIN_RELAY_PUMP, RELAY_SAFE_LEVEL);   // Cetik OFF
  Serial.println("[Relay] GPIO 5 diatur ke SAFE LEVEL (OFF).");
}

void turnPump(bool state, unsigned long durationSec, const char* trigger) {
  pinMode(PIN_RELAY_PUMP, OUTPUT);
  if (state) {
    if (durationSec == 0 || durationSec > MAX_PUMP_DURATION_SEC) {
      durationSec = 900; // Default 15 menit jika tidak ditentukan
    }
    digitalWrite(PIN_RELAY_PUMP, RELAY_ACTIVE_LEVEL);
    pumpState       = true;
    pumpDurationSec = durationSec;
    pumpStartTime   = millis();
    Serial.printf("[POMPA] >>> RELAY ON (GPIO 5 = %d). Durasi: %lu detik. Pemicu: %s <<<\n", 
                  RELAY_ACTIVE_LEVEL, durationSec, trigger);
  } else {
    digitalWrite(PIN_RELAY_PUMP, RELAY_SAFE_LEVEL);
    pumpState       = false;
    pumpDurationSec = 0;
    pumpStartTime   = 0;
    Serial.printf("[POMPA] >>> RELAY OFF (GPIO 5 = %d). Pemicu: %s <<<\n", 
                  RELAY_SAFE_LEVEL, trigger);
  }
  publishPumpStatus(trigger);
  updateLCDDisplay();
  // Jadwalkan 1x re-init LCD + pemulihan bus I2C setelah lonjakan EMI relay mereda
  pendingLcdRecoverAt = millis() + 900;
}

// =============================================================================
// MANAJEMEN LCD 20x4 I2C (Always ON + I2C Bus & EMI Auto-Recovery)
// =============================================================================
void i2cRecoverBus() {
  Wire.end();
  pinMode(PIN_I2C_SDA, INPUT_PULLUP);
  pinMode(PIN_I2C_SCL, OUTPUT);
  // Kirim 9 clock pulse I2C jika slave LCD/RTC menahan SDA tetap LOW akibat EMI
  for (int i = 0; i < 9; i++) {
    digitalWrite(PIN_I2C_SCL, HIGH);
    delayMicroseconds(10);
    digitalWrite(PIN_I2C_SCL, LOW);
    delayMicroseconds(10);
  }
  digitalWrite(PIN_I2C_SCL, HIGH);
  Wire.begin(PIN_I2C_SDA, PIN_I2C_SCL);
  Wire.setTimeOut(50);
}

void recoverLCD() {
  if (mqttClient.connected()) mqttClient.loop();
  i2cRecoverBus();
  lcd = LiquidCrystal_I2C(lcdDetectedAddr, 20, 4);
  lcd.init();
  lcd.display();
  lcd.backlight();
  lcd.clear();
  lcdBacklightOn = true;
  updateLCDDisplay();
  if (mqttClient.connected()) mqttClient.loop();
  Serial.println("[LCD] Bus I2C & LCD dipulihkan.");
}

void setLcdScreen(bool turnOn) {
  (void)turnOn; // Parameter unused - LCD always ON
  lcd.display();
  lcd.backlight();
  lcdBacklightOn = true;
  updateLCDDisplay();
  Serial.println("[LCD] Layar MENYALA (Permanen).");
}

void initLCD() {
  // Auto-scan address I2C LCD (0x27 -> 0x3F -> full PCF8574 range)
  uint8_t lcdAddr = 0x27;
  bool found = false;
  uint8_t candidates[] = {0x27, 0x3F, 0x26, 0x25, 0x24, 0x23, 0x22, 0x21, 0x20, 0x3E, 0x3D, 0x3C, 0x3B, 0x3A, 0x39, 0x38};
  for (uint8_t i = 0; i < sizeof(candidates); i++) {
    Wire.beginTransmission(candidates[i]);
    if (Wire.endTransmission() == 0) {
      lcdAddr = candidates[i];
      found = true;
      break;
    }
  }

  lcdDetectedAddr = lcdAddr;
  Serial.printf("[LCD] Alamat I2C: 0x%02X (%s)\n", lcdAddr, found ? "Terdeteksi" : "Default");
  lcd = LiquidCrystal_I2C(lcdAddr, 20, 4);
  lcd.init();
  lcd.display();
  lcd.backlight();
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("=== SITANI.ID ===");
  lcd.setCursor(0, 1);
  lcd.print("Smart Coffee Farming");
  lcd.setCursor(0, 2);
  lcd.printf("FW: %s [0x%02X]", FIRMWARE_VERSION, lcdAddr);
  lcd.setCursor(0, 3);
  lcd.print("LCD: ON Permanent  ");

  delay(3000);

  // LCD tetap menyala permanen
  setLcdScreen(true);
  Serial.println("[LCD] LCD permanen aktif (tanpa tombol).");
}

void updateLCDDisplay() {
  // Baris 0: SITANI.ID  07:30 WIB
  char timeBuf[12] = "--:-- WIB";
  if (rtcReady) {
    DateTime nowRtc = rtc.now();  // UTC
    if (nowRtc.year() >= 2025) {
      // Konversi UTC -> WIB (+7 jam)
      time_t utc = nowRtc.unixtime();
      utc += 7 * 3600;
      DateTime wib(utc);
      snprintf(timeBuf, sizeof(timeBuf), "%02d:%02d WIB", wib.hour(), wib.minute());
    }
  }
  char raw0[24], line0[21];
  snprintf(raw0, sizeof(raw0), "SITANI.ID  %s", timeBuf);
  snprintf(line0, sizeof(line0), "%-20.20s", raw0);
  lcd.setCursor(0, 0);
  lcd.print(line0);

  // Baris 1: Tanah: 28.5%  24.8 C
  char raw1[24], line1[21];
  if (lastSoilData.valid) {
    snprintf(raw1, sizeof(raw1), "Tanah:%5.1f%% %4.1f C", lastSoilData.moisture, lastSoilData.temperature);
  } else {
    snprintf(raw1, sizeof(raw1), "Tanah: --.-%%  --.- C");
  }
  snprintf(line1, sizeof(line1), "%-20.20s", raw1);
  lcd.setCursor(0, 1);
  lcd.print(line1);

  // Baris 2: pH: 5.5  EC: 136 uS
  char raw2[24], line2[21];
  if (lastSoilData.valid) {
    snprintf(raw2, sizeof(raw2), "pH:%4.1f  EC:%4.0fuS", lastSoilData.ph, lastSoilData.ec);
  } else {
    snprintf(raw2, sizeof(raw2), "pH: --.-  EC: ----uS");
  }
  snprintf(line2, sizeof(line2), "%-20.20s", raw2);
  lcd.setCursor(0, 2);
  lcd.print(line2);

  // Baris 3: Pompa: OFF [WF:OK] atau Pompa: ON (14:50)
  char raw3[24], line3[21];
  bool isWifiOk = (WiFi.status() == WL_CONNECTED);
  const char* wfTag = isWifiOk ? "WF:OK" : "WF:NO";

  if (pumpState) {
    unsigned long elapsed = (millis() - pumpStartTime) / 1000;
    unsigned long remaining = (elapsed < pumpDurationSec) ? (pumpDurationSec - elapsed) : 0;
    unsigned int m = remaining / 60;
    unsigned int s = remaining % 60;
    snprintf(raw3, sizeof(raw3), "Pompa:ON (%02u:%02u) %s", m, s, wfTag);
  } else {
    snprintf(raw3, sizeof(raw3), "Pompa:OFF   [%s]", wfTag);
  }
  snprintf(line3, sizeof(line3), "%-20.20s", raw3);
  lcd.setCursor(0, 3);
  lcd.print(line3);
}

void checkPumpFailSafeTimer() {
  if (!pumpState) return;
  unsigned long elapsedSec = (millis() - pumpStartTime) / 1000;
  if (elapsedSec >= pumpDurationSec) {
    Serial.println("[POMPA] FAIL-SAFE EXPIRED: Batas waktu siram habis. Mematikan relay.");
    turnPump(false, 0, "FAILSAFE_TIMEOUT");
  }
}

void publishPumpStatus(const char* trigger) {
  if (!mqttClient.connected()) return;

  unsigned long remaining = 0;
  if (pumpState) {
    unsigned long elapsed = (millis() - pumpStartTime) / 1000;
    remaining = (elapsed < pumpDurationSec) ? (pumpDurationSec - elapsed) : 0;
  }

  JsonDocument doc;
  doc["device_id"]        = DEVICE_ID;
  doc["relay_state"]      = pumpState ? "ON" : "OFF";
  doc["remaining_seconds"]= remaining;
  doc["trigger"]          = trigger;
  doc["timestamp"]        = getISOTimestamp();

  char buffer[256];
  serializeJson(doc, buffer);
  String topic = String(PLANTATION_TOPIC_PFX) + "/pump/status";
  mqttClient.publish(topic.c_str(), buffer, true);
}

// =============================================================================
// PEMBACAAN SENSOR SOIL 7-IN-1 — ModbusMaster (Read Holding Registers 0x0000, 7 reg)
// =============================================================================
SoilData readSoilSensorModbus() {
  SoilData data = {0, 0, 0, 0, 0, 0, 0, false};

  Serial.println("[SOIL] Membaca sensor via ModbusMaster...");

  // Kirim request: Read Holding Registers, Start=0x0000, Count=7
  uint8_t result = node.readHoldingRegisters(0x0000, 7);

  if (result == node.ku8MBSuccess) {
    // ── Ambil register raw ──────────────────────────────────────────────
    uint16_t rawMoisture    = node.getResponseBuffer(0);
    uint16_t rawTemperature = node.getResponseBuffer(1);
    uint16_t rawEC          = node.getResponseBuffer(2);
    uint16_t rawPH          = node.getResponseBuffer(3);
    uint16_t rawN           = node.getResponseBuffer(4);
    uint16_t rawP           = node.getResponseBuffer(5);
    uint16_t rawK           = node.getResponseBuffer(6);

    // ── Konversi nilai ──────────────────────────────────────────────────
    data.moisture    = rawMoisture / 10.0f;                  // %
    data.temperature = (int16_t)rawTemperature / 10.0f;      // °C (signed)
    data.ec          = (float)rawEC;                          // µS/cm
    data.ph          = rawPH / 10.0f;                         // pH
    data.nitrogen    = (float)rawN;                           // mg/kg
    data.phosphorus  = (float)rawP;                           // mg/kg
    data.potassium   = (float)rawK;                           // mg/kg
    data.valid       = true;

    // ── Debug: tampilkan raw & konversi ────────────────────────────────
    Serial.println("[SOIL] ✓ Pembacaan BERHASIL");
    Serial.println("[SOIL] --- RAW REGISTER ---");
    Serial.printf("[SOIL]   Moisture RAW   : %u\n", rawMoisture);
    Serial.printf("[SOIL]   Temperature RAW: %u\n", rawTemperature);
    Serial.printf("[SOIL]   EC RAW         : %u\n", rawEC);
    Serial.printf("[SOIL]   pH RAW         : %u\n", rawPH);
    Serial.printf("[SOIL]   N RAW          : %u\n", rawN);
    Serial.printf("[SOIL]   P RAW          : %u\n", rawP);
    Serial.printf("[SOIL]   K RAW          : %u\n", rawK);
    Serial.println("[SOIL] --- HASIL KONVERSI ---");
    Serial.printf("[SOIL]   Kelembapan  : %.1f %%\n",   data.moisture);
    Serial.printf("[SOIL]   Suhu        : %.1f C\n",    data.temperature);
    Serial.printf("[SOIL]   EC          : %.0f uS/cm\n",data.ec);
    Serial.printf("[SOIL]   pH          : %.1f\n",      data.ph);
    Serial.printf("[SOIL]   Nitrogen    : %.0f mg/kg\n",data.nitrogen);
    Serial.printf("[SOIL]   Phosphorus  : %.0f mg/kg\n",data.phosphorus);
    Serial.printf("[SOIL]   Potassium   : %.0f mg/kg\n",data.potassium);

  } else {
    // ── Gagal: tampilkan kode error, TIDAK kirim data apapun ──────────
    Serial.print("[SOIL] ✗ Pembacaan GAGAL. Error: 0x");
    if (result < 0x10) Serial.print("0");
    Serial.println(result, HEX);

    switch (result) {
      case 0xE0: Serial.println("[SOIL]   → Invalid Slave ID"); break;
      case 0xE1: Serial.println("[SOIL]   → Invalid Function"); break;
      case 0xE2: Serial.println("[SOIL]   → Response Timeout (periksa kabel/daya sensor)"); break;
      case 0xE3: Serial.println("[SOIL]   → Invalid CRC"); break;
      case 0x01: Serial.println("[SOIL]   → Illegal Function"); break;
      case 0x02: Serial.println("[SOIL]   → Illegal Data Address"); break;
      case 0x03: Serial.println("[SOIL]   → Illegal Data Value"); break;
      case 0x04: Serial.println("[SOIL]   → Slave Device Failure"); break;
      default:   Serial.println("[SOIL]   → Unknown Error"); break;
    }

    // valid = false → publishSensorData akan skip publish ke MQTT
    data.valid = false;
  }

  return data;
}

// =============================================================================
// PENYIMPANAN OFFLINE (LittleFS RING BUFFER + NVS JADWAL + RTC SYNC)
// =============================================================================
void initOfflineStorage() {
  if (!LittleFS.begin(true)) {
    littleFsReady = false;
    Serial.println("[STORAGE] Warning: LittleFS gagal diinisialisasi!");
    return;
  }
  littleFsReady = true;
  Serial.printf("[STORAGE] LittleFS siap (Total: %u KB, Terpakai: %u KB)\n",
                (unsigned)(LittleFS.totalBytes() / 1024),
                (unsigned)(LittleFS.usedBytes() / 1024));
}

void syncRTCWithNTP() {
  struct tm timeinfo;
  if (!getLocalTime(&timeinfo, 1000)) return;  // timeinfo = UTC (configTime offset 0)
  int year = timeinfo.tm_year + 1900;
  if (year < 2025) return;

  if (rtcReady) {
    rtc.adjust(DateTime(year, timeinfo.tm_mon + 1, timeinfo.tm_mday,
                        timeinfo.tm_hour, timeinfo.tm_min, timeinfo.tm_sec));  // simpan UTC ke RTC
    lastRtcNtpSync = millis();
    Serial.printf("[RTC] Tersinkronisasi dengan NTP UTC: %04d-%02d-%02d %02d:%02d:%02d\n",
                  year, timeinfo.tm_mon + 1, timeinfo.tm_mday,
                  timeinfo.tm_hour, timeinfo.tm_min, timeinfo.tm_sec);
  }
}

void loadSchedulesFromNVS() {
  prefs.begin("sitani", true);
  savedScheduleCount    = prefs.getUChar("sc_cnt", 0);
  if (savedScheduleCount > MAX_SCHEDULES) savedScheduleCount = MAX_SCHEDULES;
  soilThreshold         = prefs.getFloat("soil_thr", 45.0f);
  autoIrrigationEnabled = prefs.getBool("auto_ir", true);
  if (savedScheduleCount > 0) {
    prefs.getBytes("sc_list", savedSchedules, savedScheduleCount * sizeof(IrrigSchedule));
  }
  prefs.end();
  Serial.printf("[JADWAL NVS] Dimuat: %u jadwal | Auto=%s | Threshold=%.1f%%\n",
                savedScheduleCount, autoIrrigationEnabled ? "ON" : "OFF", soilThreshold);
}

void saveSchedulesToNVS() {
  prefs.begin("sitani", false);
  prefs.putUChar("sc_cnt", savedScheduleCount);
  prefs.putFloat("soil_thr", soilThreshold);
  prefs.putBool("auto_ir", autoIrrigationEnabled);
  if (savedScheduleCount > 0) {
    prefs.putBytes("sc_list", savedSchedules, savedScheduleCount * sizeof(IrrigSchedule));
  }
  prefs.end();
  Serial.printf("[JADWAL NVS] Tersimpan: %u jadwal ke Flash.\n", savedScheduleCount);
}

void checkOfflineSchedule() {
  // Saat MQTT terhubung, server menjalankan jadwal (karena server bisa cek cuaca hujan online).
  // ESP32 mengambil alih otomatis saat offline berbekal RTC DS3231 + sensor tanah lokal.
  if (mqttClient.connected()) return;
  if (!rtcReady || !autoIrrigationEnabled || savedScheduleCount == 0) return;

  DateTime nowRtc = rtc.now();  // UTC
  if (nowRtc.year() < 2025) return;

  // Konversi UTC -> WIB untuk pengecekan jadwal (jadwal disimpan dalam WIB)
  time_t utc = nowRtc.unixtime();
  utc += 7 * 3600;
  DateTime nowWib(utc);

  int32_t minuteKey = ((int32_t)nowWib.year() * 1000000L)
                      + ((int32_t)nowWib.month() * 10000L)
                      + ((int32_t)nowWib.day() * 100L)
                      + nowWib.hour();
  // Gabungkan hari+jam+menit ke kunci unik harian agar tidak dobel trigger dalam 1 menit
  int32_t dailyMinuteKey = ((int32_t)nowWib.day() * 10000L)
                           + ((int32_t)nowWib.hour() * 100L)
                           + nowWib.minute();
  (void)minuteKey;

  if (dailyMinuteKey == lastSchedMinuteKey) return;

  for (uint8_t i = 0; i < savedScheduleCount; i++) {
    if (!savedSchedules[i].active) continue;
    if (savedSchedules[i].hour == nowWib.hour() && savedSchedules[i].minute == nowWib.minute()) {
      lastSchedMinuteKey = dailyMinuteKey;

      if (pumpState) {
        Serial.println("[JADWAL OFFLINE] Pompa sudah menyala, dilewati.");
        return;
      }

      // Proteksi Sensor Tanah Lokal (pengganti anti-hujan saat offline)
      if (lastSoilData.valid && lastSoilData.moisture >= soilThreshold) {
        Serial.printf("[JADWAL OFFLINE] Dilewati: Tanah sudah basah (%.1f%% >= %.1f%%).\n",
                      lastSoilData.moisture, soilThreshold);
        return;
      }

      unsigned long durSec = (unsigned long)savedSchedules[i].durationMin * 60UL;
      Serial.printf("[JADWAL OFFLINE] Memicu pompa via RTC pukul %02d:%02d (%u mnt)\n",
                    nowWib.hour(), nowWib.minute(), savedSchedules[i].durationMin);
      turnPump(true, durSec, "JADWAL_OFFLINE_RTC");
      return;
    }
  }
}

void saveOfflineSensorLog(const SoilData& data, const String& isoTs) {
  if (!littleFsReady || !data.valid) return;

  // Rotasi file bila melebihi ~60 KB agar total terpakai maksimal ~120 KB (ring buffer)
  if (LittleFS.exists(OFFLINE_CURR_PATH)) {
    File fCheck = LittleFS.open(OFFLINE_CURR_PATH, FILE_READ);
    size_t sz = fCheck ? fCheck.size() : 0;
    if (fCheck) fCheck.close();

    if (sz >= OFFLINE_MAX_FILE_BYTES) {
      if (LittleFS.exists(OFFLINE_PREV_PATH)) {
        LittleFS.remove(OFFLINE_PREV_PATH);
      }
      LittleFS.rename(OFFLINE_CURR_PATH, OFFLINE_PREV_PATH);
    }
  }

  File f = LittleFS.open(OFFLINE_CURR_PATH, FILE_APPEND);
  if (!f) {
    Serial.println("[STORAGE] Gagal membuka file buffer offline!");
    return;
  }

  // Format ringkas CSV per baris (~55 byte/record -> 15 KB/hari di interval 5 menit)
  f.printf("%s,%.1f,%.1f,%.1f,%.2f,%.1f,%.1f,%.1f\n",
           isoTs.c_str(),
           data.moisture, data.temperature, data.ec, data.ph,
           data.nitrogen, data.phosphorus, data.potassium);
  f.close();
  Serial.printf("[STORAGE] Data offline disimpan ke LittleFS (%s)\n", isoTs.c_str());
}

void flushSingleOfflineFile(const char* path) {
  if (!LittleFS.exists(path)) return;

  File f = LittleFS.open(path, FILE_READ);
  if (!f) return;

  Serial.printf("[SYNC OFFLINE] Mengirim ulang riwayat offline dari %s...\n", path);
  int sentCount = 0;

  while (f.available() && mqttClient.connected()) {
    String line = f.readStringUntil('\n');
    line.trim();
    if (line.length() < 10) continue;

    // Parse CSV: ts,m,t,ec,ph,n,p,k
    int idx[7];
    int pos = 0;
    bool ok = true;
    for (int i = 0; i < 7; i++) {
      idx[i] = line.indexOf(',', pos);
      if (idx[i] < 0) { ok = false; break; }
      pos = idx[i] + 1;
    }
    if (!ok) continue;

    String ts = line.substring(0, idx[0]);
    SoilData d;
    d.moisture    = line.substring(idx[0] + 1, idx[1]).toFloat();
    d.temperature = line.substring(idx[1] + 1, idx[2]).toFloat();
    d.ec          = line.substring(idx[2] + 1, idx[3]).toFloat();
    d.ph          = line.substring(idx[3] + 1, idx[4]).toFloat();
    d.nitrogen    = line.substring(idx[4] + 1, idx[5]).toFloat();
    d.phosphorus  = line.substring(idx[5] + 1, idx[6]).toFloat();
    d.potassium   = line.substring(idx[6] + 1).toFloat();
    d.valid       = true;

    if (publishSensorPayload(d, ts)) {
      sentCount++;
    }
    mqttClient.loop();
    delay(40); // beri jeda tipis agar broker & loop tidak macet
  }

  bool eofReached = !f.available();
  f.close();

  if (eofReached) {
    LittleFS.remove(path);
    Serial.printf("[SYNC OFFLINE] Selesai %s (%d record terkirim).\n", path, sentCount);
  }
}

void flushOfflineLogs() {
  if (!littleFsReady || !mqttClient.connected()) return;
  static unsigned long lastFlushTry = 0;
  if (millis() - lastFlushTry < 3000) return;
  lastFlushTry = millis();

  if (LittleFS.exists(OFFLINE_PREV_PATH)) {
    flushSingleOfflineFile(OFFLINE_PREV_PATH);
  }
  if (mqttClient.connected() && LittleFS.exists(OFFLINE_CURR_PATH)) {
    flushSingleOfflineFile(OFFLINE_CURR_PATH);
  }
}

// =============================================================================
// PUBLISH SENSOR DATA KE MQTT — hanya jika data REAL dari sensor fisik
// =============================================================================
bool publishSensorPayload(const SoilData& data, const String& isoTs) {
  if (!mqttClient.connected() || !data.valid) {
    return false;
  }

  JsonDocument doc;
  doc["device_id"]    = DEVICE_ID;
  doc["moisture"]     = serialized(String(data.moisture, 1));
  doc["temperature"]  = serialized(String(data.temperature, 1));
  doc["ec"]           = serialized(String(data.ec, 1));
  doc["ph"]           = serialized(String(data.ph, 2));
  doc["nitrogen"]     = serialized(String(data.nitrogen, 1));
  doc["phosphorus"]   = serialized(String(data.phosphorus, 1));
  doc["potassium"]    = serialized(String(data.potassium, 1));
  doc["is_simulation"]= false;
  doc["timestamp"]    = isoTs;

  char buffer[512];
  serializeJson(doc, buffer);
  String topic = String(PLANTATION_TOPIC_PFX) + "/sensor";
  bool sent = mqttClient.publish(topic.c_str(), buffer);
  if (sent) {
    Serial.printf("[MQTT] Data sensor terkirim (%s).\n", isoTs.c_str());
  }
  return sent;
}

// =============================================================================
// KONEKSI & HANDLER MQTT
// =============================================================================
void connectWiFi() {
  if (WiFi.status() == WL_CONNECTED) return;
  Serial.printf("[WiFi] Menghubungkan ke AP Utama: %s", WIFI_SSID_PRIMARY);
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID_PRIMARY, WIFI_PASS_PRIMARY);

  int tries = 0;
  while (WiFi.status() != WL_CONNECTED && tries < 15) {
    delay(500);
    Serial.print(".");
    tries++;
  }

  // Jika AP utama belum tersedia, coba fallback ke AP cadangan agar ESP32 tetap online
  if (WiFi.status() != WL_CONNECTED && strlen(WIFI_SSID_FALLBACK) > 0) {
    Serial.printf("\n[WiFi] %s belum terjangkau. Mencoba AP Cadangan: %s", WIFI_SSID_PRIMARY, WIFI_SSID_FALLBACK);
    WiFi.disconnect();
    delay(300);
    WiFi.begin(WIFI_SSID_FALLBACK, WIFI_PASS_FALLBACK);
    tries = 0;
    while (WiFi.status() != WL_CONNECTED && tries < 15) {
      delay(500);
      Serial.print(".");
      tries++;
    }
  }

  if (WiFi.status() == WL_CONNECTED) {
    Serial.printf("\n[WiFi] Terhubung ke %s! IP: %s\n", WiFi.SSID().c_str(), WiFi.localIP().toString().c_str());
  } else {
    Serial.println("\n[WiFi] Gagal koneksi ke semua AP. Beroperasi offline.");
  }
}

void maintainWiFiNonBlocking() {
  unsigned long now = millis();
  if (now - lastWiFiReconnectTry < 12000UL) return;
  lastWiFiReconnectTry = now;

  WiFi.mode(WIFI_STA);
  if (!wifiTryPrimaryNext || strlen(WIFI_SSID_FALLBACK) == 0) {
    Serial.printf("[WiFi] Non-blocking connect ke %s...\n", WIFI_SSID_PRIMARY);
    WiFi.begin(WIFI_SSID_PRIMARY, WIFI_PASS_PRIMARY);
    wifiTryPrimaryNext = true;
  } else {
    Serial.printf("[WiFi] Non-blocking connect ke fallback %s...\n", WIFI_SSID_FALLBACK);
    WiFi.begin(WIFI_SSID_FALLBACK, WIFI_PASS_FALLBACK);
    wifiTryPrimaryNext = false;
  }
}

void publishStatusHeartbeat(bool syncSchedule) {
  if (!mqttClient.connected()) return;
  JsonDocument doc;
  doc["device_id"]        = DEVICE_ID;
  doc["status"]           = "ONLINE";
  doc["firmware_version"] = FIRMWARE_VERSION;
  doc["ip"]               = WiFi.localIP().toString();
  doc["mac"]              = WiFi.macAddress();
  doc["wifi_ssid"]        = WiFi.SSID();
  doc["wifi_rssi"]        = WiFi.RSSI();
  if (syncSchedule) {
    doc["sync_sched"] = true;
  }
  char buf[320];
  serializeJson(doc, buf);
  mqttClient.publish((String(PLANTATION_TOPIC_PFX) + "/status").c_str(), buf);
}

void connectMQTT() {
  if (WiFi.status() != WL_CONNECTED) return;
  Serial.print("[MQTT] Menghubungkan ke Mosquitto...");

  String clientId = "ESP32_HeadUnit_" + String(DEVICE_ID);
  if (mqttClient.connect(clientId.c_str(), MQTT_USER, MQTT_PASS)) {
    Serial.println(" Berhasil!");

    String pumpCmdTopic = String(PLANTATION_TOPIC_PFX) + "/pump/command";
    String otaCmdTopic  = String(PLANTATION_TOPIC_PFX) + "/ota/command";
    String schedTopic   = String(PLANTATION_TOPIC_PFX) + "/schedule";

    mqttClient.subscribe(pumpCmdTopic.c_str());
    mqttClient.subscribe(otaCmdTopic.c_str());
    mqttClient.subscribe(schedTopic.c_str());

    lastStatusHeartbeatAt = millis();
    publishStatusHeartbeat(true);
  } else {
    Serial.printf(" Gagal, rc=%d. Coba lagi 5s.\n", mqttClient.state());
  }
}

void mqttCallback(char* topic, byte* payload, unsigned int length) {
  Serial.printf("[MQTT RX] [%s] ", topic);
  char jsonBuffer[2048];
  if (length >= sizeof(jsonBuffer)) length = sizeof(jsonBuffer) - 1;
  memcpy(jsonBuffer, payload, length);
  jsonBuffer[length] = '\0';

  JsonDocument doc;
  DeserializationError err = deserializeJson(doc, jsonBuffer);
  if (err) {
    Serial.printf("JSON parse error: %s\n", err.c_str());
    return;
  }

  String topicStr = String(topic);
  if (topicStr.endsWith("/pump/command")) {
    handlePumpCommand(doc);
  } else if (topicStr.endsWith("/ota/command")) {
    handleOTACommand(doc);
  } else if (topicStr.endsWith("/schedule")) {
    handleScheduleCommand(doc);
  }
}

void handleScheduleCommand(const JsonDocument& doc) {
  const char* targetDev = doc["device_id"];
  if (targetDev && strcmp(targetDev, DEVICE_ID) != 0) return;

  if (!doc["soil_threshold"].isNull()) {
    soilThreshold = doc["soil_threshold"].as<float>();
  }
  if (!doc["auto_irrigation"].isNull()) {
    autoIrrigationEnabled = doc["auto_irrigation"].as<bool>();
  }

  // Jika RTC belum sinkron NTP dan server mengirim unix_time UTC, pakai untuk menyamakan jam RTC
  if (!doc["unix_time"].isNull() && rtcReady) {
    DateTime nowRtc = rtc.now();
    if (nowRtc.year() < 2025) {
      uint32_t u = doc["unix_time"].as<uint32_t>();
      rtc.adjust(DateTime(u));  // UTC langsung ke RTC
    }
  }

  JsonArrayConst arr = doc["schedules"].as<JsonArrayConst>();
  if (!arr.isNull()) {
    uint8_t idx = 0;
    for (JsonObjectConst item : arr) {
      if (idx >= MAX_SCHEDULES) break;
      const char* t = item["time"] | "06:30";
      int h = 6, m = 30;
      sscanf(t, "%d:%d", &h, &m);
      savedSchedules[idx].hour        = (uint8_t)constrain(h, 0, 23);
      savedSchedules[idx].minute      = (uint8_t)constrain(m, 0, 59);
      savedSchedules[idx].durationMin = (uint16_t)max(1, (int)(item["duration"] | 15));
      savedSchedules[idx].active      = item["active"] | true;
      idx++;
    }
    savedScheduleCount = idx;
  }

  saveSchedulesToNVS();
}

void handlePumpCommand(const JsonDocument& doc) {
  String cmd = doc["command"].as<String>();
  cmd.trim();
  cmd.toUpperCase();

  unsigned long duration = doc["duration"] | 900;
  if (duration == 0) duration = 900;
  const char* user = doc["user"] | "REMOTE";

  Serial.printf("[POMPA RX] Perintah Diterima: '%s' (Durasi: %lu dtk)\n", cmd.c_str(), duration);

  if (cmd == "ON" || cmd == "1" || cmd == "TRUE") {
    turnPump(true, duration, user);
  } else if (cmd == "OFF" || cmd == "0" || cmd == "FALSE") {
    turnPump(false, 0, user);
  } else {
    Serial.printf("[POMPA RX] Perintah tidak dikenal: %s\n", cmd.c_str());
  }
}

// =============================================================================
// OVER-THE-AIR (OTA) DUAL PARTITION UPDATER WITH SHA-256
// =============================================================================
void handleOTACommand(const JsonDocument& doc) {
  const char* targetDev = doc["device_id"];
  if (targetDev && strcmp(targetDev, DEVICE_ID) != 0) return;

  const char* url = doc["url"] | doc["firmware_url"];
  const char* expectedSha256 = doc["sha256"];

  if (!url || !expectedSha256) {
    Serial.println("[OTA] Error: URL atau SHA-256 tidak lengkap.");
    return;
  }

  // Aturan keamanan: matikan pompa sebelum flashing!
  if (pumpState) {
    Serial.println("[OTA Safety] Mematikan pompa sebelum OTA download!");
    turnPump(false, 0, "SAFETY_PRE_OTA_SHUTDOWN");
    delay(500);
  }

  executeOTA(url, expectedSha256);
}

void executeOTA(const char* fileUrl, const char* expectedSha256) {
  Serial.printf("[OTA] Memulai unduhan firmware dari: %s\n", fileUrl);

  HTTPClient http;
  http.setFollowRedirects(HTTPC_STRICT_FOLLOW_REDIRECTS);
  http.begin(fileUrl);
  int httpCode = http.GET();

  if (httpCode != HTTP_CODE_OK) {
    Serial.printf("[OTA] Gagal unduh HTTP error: %d\n", httpCode);
    http.end();
    return;
  }

  int contentLength = http.getSize();
  if (contentLength <= 0) {
    Serial.println("[OTA] Ukuran konten tidak valid!");
    http.end();
    return;
  }

  if (!Update.begin(contentLength)) {
    Serial.println("[OTA] Tidak cukup ruang partisi OTA.");
    http.end();
    return;
  }

  mbedtls_sha256_context sha_ctx;
  mbedtls_sha256_init(&sha_ctx);
  mbedtls_sha256_starts(&sha_ctx, 0);

  WiFiClient* stream  = http.getStreamPtr();
  size_t written      = 0;
  uint8_t buff[1024];

  while (http.connected() && (written < (size_t)contentLength)) {
    size_t available = stream->available();
    if (available) {
      int toRead   = available > sizeof(buff) ? sizeof(buff) : available;
      int bytesRead= stream->readBytes(buff, toRead);
      mbedtls_sha256_update(&sha_ctx, buff, bytesRead);
      Update.write(buff, bytesRead);
      written += bytesRead;
    }
    delay(1);
  }

  unsigned char outputHash[32];
  mbedtls_sha256_finish(&sha_ctx, outputHash);
  mbedtls_sha256_free(&sha_ctx);

  char calculatedSha[65];
  for (int i = 0; i < 32; i++) {
    sprintf(&calculatedSha[i * 2], "%02x", outputHash[i]);
  }
  calculatedSha[64] = '\0';

  Serial.printf("[OTA] Computed  SHA-256: %s\n", calculatedSha);
  Serial.printf("[OTA] Expected  SHA-256: %s\n", expectedSha256);

  if (strcasecmp(calculatedSha, expectedSha256) != 0) {
    Serial.println("[OTA Integrity FAILED] Checksum tidak cocok! Membatalkan.");
    Update.abort();
    http.end();
    return;
  }

  if (Update.end() && Update.isFinished()) {
    Serial.println("[OTA SUCCESS] Flashing selesai. Restart...");
    http.end();
    delay(1000);
    ESP.restart();
  } else {
    Serial.printf("[OTA Error] Error #%u\n", Update.getError());
    http.end();
  }
}

// =============================================================================
// TIMESTAMP RTC & NTP (WIB)
// =============================================================================
String getISOTimestamp() {
  if (rtcReady) {
    DateTime now = rtc.now();  // ini UTC
    if (now.year() >= 2025) {
      // Konversi UTC -> WIB (+7 jam)
      time_t utc = now.unixtime();
      utc += 7 * 3600;
      DateTime wib(utc);
      char buf[30];
      snprintf(buf, sizeof(buf), "%04d-%02d-%02dT%02d:%02d:%02d",
               wib.year(), wib.month(), wib.day(),
               wib.hour(), wib.minute(), wib.second());
      return String(buf);
    }
  }
  struct tm timeinfo;
  if (getLocalTime(&timeinfo, 100) && (timeinfo.tm_year + 1900) >= 2025) {
    // configTime offset 0 = UTC, konversi ke WIB
    time_t utc = mktime(&timeinfo);
    utc += 7 * 3600;
    DateTime wib(utc);
    char buf[30];
    snprintf(buf, sizeof(buf), "%04d-%02d-%02dT%02d:%02d:%02d",
             wib.year(), wib.month(), wib.day(),
             wib.hour(), wib.minute(), wib.second());
    return String(buf);
  }
  return "1970-01-01T00:00:00";
}
