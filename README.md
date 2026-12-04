# 🌱 SITANI.ID — Smart Coffee Plantation IoT System

Platform Internet of Things (IoT) untuk monitoring parameter kesuburan tanah (Soil 7-in-1 Modbus RTU), otomatisasi irigasi pintar perkebunan kopi Robusta, dan manajemen perkebunan terintegrasi berbasis **ESP32 (Firmware v1.9.0)**, **RTC DS3231**, **LCD 20x4 I2C**, **Mosquitto MQTT Broker**, **Laravel 13 (PHP 8.3)**, **MySQL**, dan **Tailwind CSS Web Dashboard** (Studi Kasus: Perkebunan Kopi Air Naningan, Kabupaten Tanggamus, Lampung).

Production URL: **[https://sitani.id](https://sitani.id)**

---

## 📸 Fitur Utama Sistem

Sistem dirancang secara khusus untuk kebutuhan perkebunan kopi berbukit bertenaga PLTS (Solar Cell) dengan probe sensor Modbus pada kedalaman perakaran kopi (~20 cm):

1. **Monitoring 7 Parameter Tanah (Soil 7-in-1 RS485 Modbus RTU)**:
   - Kelembapan Tanah (% VWC dengan indikator: Kering `<24%`, Cukup `24–45%`, Basah `>45%`).
   - Suhu Tanah (°C).
   - Daya Hantar Listrik / Kadar Pupuk EC (µS/cm).
   - Derajat Keasaman Tanah (pH).
   - Unsur Hara Makro Tanah: Nitrogen (N), Fosfor (P), dan Kalium (K) dalam mg/kg.
2. **Kendali Pompa Siram Cerdas & Terproteksi (Decoupled UX)**:
   - Pemilihan preset durasi cepat (15 Menit, 30 Menit, 60 Menit) hanya memilih durasi tanpa langsung menyalakan pompa.
   - Pompa baru aktif ketika menekan tombol utama *"Nyalakan Pompa (X Menit)"*.
   - **Proteksi Countdown Aktif**: Saat pompa berjalan, tombol preset terkunci (*disabled*) sehingga tidak akan mereset hitung mundur secara tidak sengaja.
   - **Sinkronisasi Multi-Dashboard Real-Time**: Countdown tersinkronisasi detik demi detik antara Dashboard Petani, Dashboard Admin, dan Dashboard Mitra/ITERA berbasis server timestamp `pump_turn_off_at`.
3. **Jadwal Siram Otomatis (Online + Offline RTC) & Smart Rain Delay**:
   - **Saat Online (Server Scheduler `sitani:run-schedules` tiap 1 menit):**
     - **Sensor Tanah sebagai Penentu Akhir (*Ground Truth*):** Jika kelembapan tanah sudah basah (`>= soil_threshold`), penyiraman langsung dilewati.
     - **Smart Rain Delay 30 Menit (Open-Meteo):** Jika tanah kering namun API cuaca mendeteksi hujan, sistem menunda **30 menit** lalu memeriksa ulang sensor tanah fisik. Bila hujan benar membasahi tanah (`>= 45%`), jadwal dibatalkan; bila API meleset atau hanya hujan sebentar (`< 45%`), pompa tetap menyala.
   - **Saat Offline (Cadangan Lokal ESP32 + RTC DS3231):**
     - Daftar jadwal dan `soil_threshold` otomatis disinkronkan ke memori Flash NVS ESP32 (`Preferences`) dan waktu RTC disinkronkan dengan NTP WIB.
     - Ketika internet/WiFi mati, ESP32 mengeksekusi jadwal secara mandiri via **RTC DS3231** sambil tetap menahan penyiraman bila tanah lokal sudah basah.
4. **Offline Data Logger Grafik (*Store-and-Forward* LittleFS)**:
   - **Pembacaan sensor lokal (Core 0):** setiap **30 detik** untuk tampilan LCD & proteksi pompa tanpa membebani memori.
   - **Pengiriman / Penyimpanan riwayat grafik:** setiap **5 menit**. Jika koneksi terputus, data lengkap dengan timestamp RTC disimpan ke *LittleFS ring buffer* (batas aman maks ~120 KB) lalu otomatis dikirim bertahap ke server begitu koneksi kembali.
5. **Layar LCD 20x4 I2C & Tombol Standby (Power Saving)**:
   - Tampilan ringkas 4 baris di box panel kebun: Jam WIB, Kelembapan, Suhu, pH, EC, status Pompa, dan koneksi WiFi.
   - Dilengkapi **Push Button (GPIO 23 ke GND)**: Tekan untuk menyalakan layar, otomatis mati (*Auto-Sleep*) setelah 30 detik untuk menghemat baterai PLTS.
6. **Dual-Core FreeRTOS & Multi-WiFi Fallback**:
   - **Core 0**: Khusus pembacaan sensor Modbus RS485 secara non-blocking agar tidak bentrok dengan I2C maupun MQTT.
   - **Core 1**: MQTT listener, kontrol relay instan, LCD, RTC, dan penyimpanan LittleFS.
   - **Kredensial WiFi:** Utama `SITANI.ID` (`sitani2026`) dengan jaringan cadangan otomatis.
7. **Riwayat Firmware, 1-Klik Rollback & Antrean OTA Offline**:
   - Seluruh versi binary `.bin` tersimpan di server lengkap dengan riwayat & catatan rilis.
   - Admin dapat melakukan **Rollback 1-Klik** ke versi sebelumnya atau menjadwalkan OTA saat perangkat offline (server otomatis mengirim perintah OTA begitu ESP32 kembali terhubung internet).
   - Verifikasi checksum **SHA-256** lokal di ESP32 sebelum menulis partisi boot OTA.

---

## 🏛️ Arsitektur Sistem

```
┌───────────────────────────────────────────────────┐
│          HARDWARE PERKEBUNAN (ESP32)              │
│  - ESP32 Development Board (v1.9.0)               │
│  - Soil 7-in-1 Modbus RTU (Baudrate 4800)         │
│  - RS485 MAX485 (RX2:16, TX2:17, DE/RE:4)         │
│  - RTC DS3231 I2C (SDA:21, SCL:22, NTP Sync)      │
│  - LCD 20x4 I2C (Addr: 0x27 / 0x3F)               │
│  - Tombol Layar Tactile (GPIO 23 ke GND)          │
│  - Relay Pompa (GPIO 5, Active HIGH)              │
│  - NVS Jadwal Offline + LittleFS Ring Buffer      │
│  - Dual OTA Partition (OTA_0 & OTA_1)             │
└──────────────────────┬────────────────────────────┘
                       │ MQTT (WiFi `SITANI.ID`)
                       ▼
┌───────────────────────────────────────────────────┐
│            VPS LINUX UBUNTU (sitani.id)           │
│  - Mosquitto MQTT Broker (:1883)                  │
│  - Supervisor Worker: php artisan mqtt:listen     │
│  - Cron Scheduler: sitani:run-schedules (1 mnt)   │
│  - Laravel 13 Fullstack Engine (PHP 8.3)          │
│  - MySQL Database (sitani_db)                     │
│  - Nginx Reverse Proxy + Let's Encrypt SSL        │
└──────────────────────┬────────────────────────────┘
                       │ HTTPS / JSON REST API
                       ▼
┌───────────────────────────────────────────────────┐
│             DASHBOARD WEB SITANI.ID               │
│    • ADMIN    • PETANI    • MITRA / ITERA         │
└───────────────────────────────────────────────────┘
```

---

## 🔌 Pemetaan Pinout Hardware ESP32

| Komponen | Pin Komponen | Pin ESP32 | Keterangan |
|---|---|---|---|
| **Relay Pompa** | IN | **GPIO 5** | Active HIGH (HIGH = Pompa ON, LOW = Pompa OFF & Safe Boot) |
| | VCC | 5V / VIN | Sumber daya relay module |
| | GND | GND | Ground bersama (Common GND) |
| **Push Button Layar** | Kaki 1 | **GPIO 23** | Tombol tactile momentary (Internal Pull-Up bawaan ESP32) |
| | Kaki 2 | GND | Terhubung ke GND |
| **LCD 20x4 I2C** | SDA | **GPIO 21** | Paralel jalur data I2C bersama RTC |
| | SCL | **GPIO 22** | Paralel jalur clock I2C bersama RTC |
| | VCC | 5V / VIN | Daya backlight modul LCD |
| | GND | GND | Ground bersama |
| **RTC DS3231** | SDA | **GPIO 21** | I2C Data waktu real-time |
| | SCL | **GPIO 22** | I2C Clock waktu real-time |
| | VCC | 3.3V / 5V | Daya modul RTC (backup baterai koin) |
| | GND | GND | Ground bersama |
| **MAX485 RS485** | RO | **GPIO 16** | Hardware Serial UART2 (RX2) |
| | DI | **GPIO 17** | Hardware Serial UART2 (TX2) |
| | DE & RE | **GPIO 4** | Flow control transmit/receive (jumper DE + RE) |
| | VCC | 5V | Daya modul transceiver MAX485 |
| | GND | GND | Ground bersama |
| **Sensor Soil 7-in-1** | Cokelat (VCC) | +12V DC | Sumber daya PLTS / Aki 12V (Jangan hubungkan ke pin 3.3V) |
| | Hitam (GND) | GND DC & ESP32 | Wajib Common Ground dengan ESP32 |
| | Kuning (A+) | Pin A MAX485 | RS485 Differential Data (+) |
| | Biru (B-) | Pin B MAX485 | RS485 Differential Data (-) |

---

## 👥 Sistem Tiga Role Pengguna (RBAC)

1. **ADMIN** (`admin@sitani.id` / `12345`):
   - Monitoring komprehensif kebun, log telemetri Modbus, dan grafik fluktuasi multi-periode.
   - Kendali manual pompa dengan durasi preset/kustom dan stop darurat.
   - Manajemen perangkat IoT, ambang batas kelembapan (*soil threshold*), dan manajemen jadwal siram otomatis.
   - Manajemen firmware OTA: upload `.bin`, riwayat versi, **1-Klik Rollback**, dan antrean OTA otomatis saat alat kembali online.
   - Manajemen pengguna dan export riwayat telemetri format `.csv`.

2. **PETANI** (`petani@sitani.id` / `12345`):
   - Antarmuka ramah petani dengan visualisasi sederhana dan bahasa Indonesia yang mudah dimengerti.
   - Indikator status tanah instan (Cukup Air, Kering Perlu Siram, Basah).
   - Kendali pompa siram cepat (preset 15m, 30m, 60m) dengan proteksi pemilihan durasi saat pompa berjalan.
   - Hitung mundur sisa penyiraman (*live countdown*) real-time.
   - Pengaturan jam siram otomatis dan pemantauan cuaca kebun Air Naningan.

3. **MITRA / ITERA** (`mitra@sitani.id` / `12345`):
   - Peran akademik & riset Smart Farming Institut Teknologi Sumatera (ITERA).
   - Pemantauan rasio N-P-K, status kelembapan tanah, dan status pompa secara *read-only*.
   - Fitur ekspor dataset riwayat lengkap untuk keperluan penelitian dan analisis ilmiah.

---

## 📁 Struktur Direktori Proyek

```
sitani/
├── app/
│   ├── Console/Commands/
│   │   ├── MqttListenerCommand.php          # Daemon konsumsi MQTT + sync jadwal & antrean OTA
│   │   └── RunIrrigationSchedulesCommand.php# Scheduler jadwal siram + cek hujan & tanah
│   ├── Http/Controllers/
│   │   ├── Api/FirmwareController.php       # Upload, aktifkan, unduh, & cek update firmware
│   │   ├── AdminController.php              # Controller admin, perangkat, jadwal, & trigger OTA
│   │   ├── DashboardController.php          # Controller dashboard petani & mitra ITERA
│   │   └── SensorController.php             # REST API data sensor, pompa, log, & ekspor CSV
│   └── Models/                              # Device, Firmware, SensorReading, ValveLog, Schedule, User
├── esp32/
│   ├── partitions_two_ota.csv               # Skema partisi dual OTA + SPIFFS/LittleFS
│   └── main/
│       └── sitani_esp32_firmware/
│           └── sitani_esp32_firmware.ino    # Firmware v1.9.0 (FreeRTOS, Modbus, LCD, NVS, LittleFS, OTA)
├── resources/
│   └── views/
│       ├── admin/dashboard.blade.php        # View Dashboard Admin & Riwayat Firmware
│       ├── user/dashboard.blade.php         # View Dashboard Petani
│       ├── mitra/dashboard.blade.php        # View Dashboard Mitra/ITERA
│       └── auth/login.blade.php             # Halaman Login Multi-Role
├── routes/
│   ├── web.php                              # Routing antarmuka web & autentikasi
│   ├── api.php                              # Routing REST API mikrokontroler & dashboard
│   └── console.php                          # Penjadwalan artisan (`sitani:run-schedules`)
├── docs/
│   ├── BUKU_MANUAL_SITANI.md                # Buku manual lengkap untuk Petani & Dosen/ITERA
│   ├── HARDWARE_WIRING.md                   # Panduan lengkap pengkabelan pinout fisik
│   └── DEPLOYMENT_GUIDE.md                  # Panduan instalasi dan deployment VPS
└── README.md
```

---

## 🚀 Panduan Menjalankan Sistem Lokal & Server

### Persyaratan Sistem:
- PHP >= 8.2 & Composer
- MySQL / MariaDB Server
- Extension PHP: `pdo_mysql`, `curl`, `mbstring`, `openssl`, `bcmath`

### Langkah Instalasi Lokal:

```bash
# 1. Masuk ke folder proyek
cd /path/to/sitani

# 2. Pasang dependensi PHP
composer install

# 3. Salin file konfigurasi lingkungan dan generate key
cp .env.example .env
php artisan key:generate

# 4. Sesuaikan konfigurasi database MySQL di file .env lalu migrasi
php artisan migrate --seed

# 5. Jalankan local development server
php artisan serve
```

### Layanan Background (Production / Lokal dengan Hardware):
```bash
# 1. Jalankan MQTT Listener untuk menerima data sensor & status ESP32
php artisan mqtt:listen

# 2. Jalankan Laravel Scheduler (cron tiap 1 menit di VPS) untuk jadwal siram & anti-hujan
php artisan schedule:run
```

---

## 🛡️ Protokol Keamanan & Fail-Safe Hardware

1. **Booting Fail-Safe Protection**: Pin relay GPIO 5 dipaksa ke `LOW` seketika ESP32 menyala/booting untuk mencegah pemicuan pompa liar saat terjadi pemadaman atau lonjakan listrik PLTS.
2. **Hardware Countdown Timer**: Durasi penyiraman dihitung langsung di RAM ESP32. Jika koneksi internet/WiFi/MQTT terputus di tengah proses siram, pompa tetap mati otomatis saat durasi habis.
3. **Safety Interlock Anti-Hujan & Tanah Basah**: Jadwal siram otomatis tidak akan menyalakan pompa jika API cuaca mendeteksi hujan atau sensor tanah mendeteksi kelembapan sudah di atas `soil_threshold`.
4. **Safety Interlock & Rollback OTA**: Saat proses update OTA berlangsung, relay pompa dipastikan dalam kondisi nonaktif dan checksum **SHA-256** diverifikasi penuh sebelum binary ditulis ke partisi boot. Riwayat versi sebelumnya tetap tersimpan di server untuk 1-klik rollback.
