# 📘 BUKU MANUAL & PANDUAN LENGKAP SITANI.ID
**Smart Coffee Plantation IoT Monitoring & Automated Irrigation System**  
*(Studi Kasus: Perkebunan Kopi Robusta — Air Naningan, Kabupaten Tanggamus, Lampung)*  
**Versi Sistem:** Firmware `v1.9.0` • Web Platform `https://sitani.id`

---

> **Tentang Buku Manual Ini:**  
> Dokumen ini disatukan menjadi **1 file master terlengkap** agar Anda mudah mencetak, membagikan, atau mempresentasikan seluruh aspek **SITANI.ID** (dari sisi **Dosen/Penguji**, **Mitra Riset**, hingga **Petani di Kebun**).  
> *(Catatan: Panduan perakitan kabel detail tetap tersedia di `HARDWARE_WIRING.md`, dan panduan teknis deployment di `DEPLOYMENT_GUIDE.md`).*

---

## DAFTAR ISI
1. [Gambaran Umum Sistem](#1-gambaran-umum-sistem)
2. [Teknologi yang Digunakan (Tech Stack Lengkap)](#2-teknologi-yang-digunakan-tech-stack-lengkap)
3. [Panduan Agronomi Kopi: Kapan Waktu Menyiram & Arti Nilai Sensor](#3-panduan-agronomi-kopi-kapan-waktu-menyiram--arti-nilai-sensor)
4. [Panduan Penggunaan Website & Alat (Petani, Admin, Mitra)](#4-panduan-penggunaan-website--alat-petani-admin-mitra)
5. [Cara Kerja Sistem: Baca Lokal 30 Detik, Logging 5 Menit, Anti-Hujan & Offline](#5-cara-kerja-sistem-baca-lokal-30-detik-logging-5-menit-anti-hujan--offline)
6. [Penjelasan Teknis & Arsitektur untuk Dosen / Penguji](#6-penjelasan-teknis--arsitektur-untuk-dosen--penguji)
7. [Pemetaan Pinout & Pemecahan Masalah (Troubleshooting Lapangan)](#7-pemetaan-pinout--pemecahan-masalah-troubleshooting-lapangan)
8. [Tanya Jawab Penting (FAQ Petani & Sidang/Presentasi)](#8-tanya-jawab-penting-faq-petani--sidangpresentasi)

---

## 1. Gambaran Umum Sistem

**SITANI.ID** adalah platform Internet of Things (IoT) yang memantau kondisi tanah perkebunan kopi Robusta secara *real-time* menggunakan probe sensor **Soil 7-in-1** pada kedalaman zona perakaran (`±20 cm`) dan mengendalikan pompa irigasi tetes secara **manual via web** maupun **otomatis terjadwal**.

Sistem dirancang tahan terhadap kondisi perkebunan berbukit dengan sumber listrik **PLTS (Panel Surya + Aki 12V)** serta koneksi internet kebun yang dapat sewaktu-waktu putus:
- **Memantau 7 Parameter Tanah:** Kelembapan Air (*Moisture*), Suhu Tanah, Daya Hantar Listrik (*EC*), Keasaman (*pH*), Nitrogen (*N*), Fosfor (*P*), dan Kalium (*K*).
- **Irigasi Pintar Anti-Banjir (*Smart Rain Delay* + Sensor Tanah):** Penyiraman otomatis ditahan jika tanah sudah lembap (`≥ 45%`), dan bila API cuaca mendeteksi hujan saat tanah masih kering, sistem menunda **30 menit** untuk verifikasi ulang lewat sensor tanah fisik.
- **Tetap Berjalan Saat Internet Mati (*Offline-Resilient*):** Dilengkapi modul jam berbaterai **RTC DS3231**, penyimpanan jadwal offline di **NVS Flash**, dan penyimpanan log grafik offline di **LittleFS**.
- **Layar LCD 20x4 Hemat Daya di Kebun:** Petani bisa menekan 1 tombol untuk melihat kondisi tanah & pompa langsung di box alat tanpa perlu membuka HP.

---

## 2. Teknologi yang Digunakan (*Tech Stack* Lengkap)

Berikut teknologi aktual yang digunakan di seluruh lapisan sistem SITANI.ID beserta fungsi dan alasan pemilihannya (sangat membantu untuk sesi tanya-jawab dengan dosen):

### A. Lapisan Perangkat Keras & Embedded Firmware (*Edge IoT*)

| Komponen / Teknologi | Versi / Spesifikasi | Fungsi & Alasan Pemilihan |
|---|---|---|
| **ESP32 (`ESP-WROOM-32`)** | Dual-Core Xtensa LX6, ESP32 Core `3.3.8` | Otak sistem dengan Wi-Fi bawaan dan **FreeRTOS Dual-Core** (Core 0 baca sensor, Core 1 kendali relay/MQTT tanpa lag). |
| **Bahasa & Toolchain** | C++ Arduino Framework, `arduino-cli` | Ekosistem library IoT matang dan dukungan partisi Dual-OTA resmi ESP32. |
| **Sensor Soil 7-in-1 RS485** | Modbus RTU `4800 baud`, Reg `0x0000–0x0006` | Mengukur 7 parameter kesuburan tanah sekaligus dalam satu probe tahan air (`±20 cm`). |
| **Transceiver MAX485** | UART2 (`GPIO 16/17`, DE/RE `GPIO 4`) | Mengubah sinyal diferensial RS485 menjadi TTL serial agar kabel sensor bisa ditarik panjang tanpa gangguan *noise*. |
| **RTC DS3231** | I2C (`GPIO 21/22`), Baterai CR2032 | Menjaga jam WIB tetap akurat meskipun listrik padam atau Wi-Fi mati berhari-hari (tersinkron otomatis dengan NTP). |
| **LCD 20x4 I2C + Push Button** | Addr `0x27`/`0x3F`, Tombol `GPIO 23` | Antarmuka lokal bagi petani di kebun dengan fitur *Auto-Sleep* 30 detik demi menghemat baterai PLTS. |
| **Modul Relay 5V** | `GPIO 5` (*Active HIGH*, Boot `LOW`) | Menggerakkan kontaktor/pompa air dengan pengaman agar pompa tidak pernah nyala liar saat alat baru menyala. |
| **Preferences (NVS Flash)** | Memori internal non-volatile ESP32 | Menyimpan daftar jadwal siram dan batas `soil_threshold` agar tidak hilang saat alat mati/offline. |
| **LittleFS** | *Ring buffer* 2 file (kapasitas max `~120 KB`) | Menyimpan antrean data grafik saat Wi-Fi terputus (*Store-and-Forward*), bertahan ±7 hari di interval 5 menit. |
| **Dual OTA + `mbedTLS` SHA-256** | Partisi `OTA_0` & `OTA_1` | Pembaruan firmware jarak jauh lewat internet disertai verifikasi hash SHA-256 agar firmware korup ditolak otomatis. |
| **Library Pendukung Firmware** | `ModbusMaster`, `RTClib`, `LiquidCrystal_I2C`, `PubSubClient`, `ArduinoJson`, `HTTPClient`, `Update` | Menangani protokol Modbus RTU, RTC, layar LCD, koneksi MQTT, JSON, dan unduh OTA. |

---

### B. Lapisan Komunikasi & Protokol

| Teknologi | Port / Detail | Peran dalam Sistem |
|---|---|---|
| **MQTT (*Eclipse Mosquitto*)** | TCP Port `1883` | Protokol *publish/subscribe* sangat ringan (hemat kuota & cepat merespons perintah pompa `< 5 ms`). |
| **Modbus RTU over RS485** | `4800 baud, 8-N-1`, Slave ID `1` | Standar industri untuk pembacaan sensor pertanian jarak jauh yang stabil. |
| **I2C Bus Paralel** | `SDA=21, SCL=22` | Satu jalur dipakai bersama untuk RTC DS3231 dan LCD 20x4 sehingga menghemat pin ESP32. |
| **NTP (*Network Time Protocol*)** | `pool.ntp.org`, `time.google.com` | Menyamakan jam modul RTC DS3231 ke waktu resmi WIB (`Asia/Jakarta`, UTC+7). |
| **HTTPS (SSL/TLS)** | Port `443` (*Let's Encrypt*) | Mengamankan akses dashboard web, REST API, dan file binary OTA `.bin`. |

---

### C. Lapisan Backend Server & Otomatisasi (*Cloud VPS*)

| Teknologi | Versi / Detail | Peran dalam Sistem |
|---|---|---|
| **Ubuntu Linux VPS + Nginx** | `nginx/1.24.0` | Server produksi (`https://sitani.id`) dan *reverse proxy* SSL untuk aplikasi web. |
| **PHP & Laravel Framework** | **PHP `8.3.6`** • **Laravel `13.42.0`** | Pengelola autentikasi multi-role, REST API, manajemen jadwal, kontrol pompa, dan manajemen firmware. |
| **MySQL Database** | `sitani_db` | Menyimpan akun pengguna, konfigurasi alat, daftar jadwal, log katup, riwayat `.bin` firmware, dan histori sensor. |
| **Supervisor Daemon** | `php artisan mqtt:listen` | Worker 24 jam yang langsung menangkap paket MQTT dari ESP32, mencegah duplikasi data offline, dan memicu antrean OTA. |
| **Linux Cron Scheduler** | `* * * * * php artisan schedule:run` | Menjalankan `sitani:run-schedules` tiap 1 menit untuk memeriksa jadwal siram otomatis. |
| **Open-Meteo Weather API** | HTTPS JSON API (Air Naningan `-5.35, 104.65`) | Menyediakan data curah hujan *real-time* (`rain`, `precipitation`, `weather_code`) & prakiraan cuaca 5 hari. |
| **Library Backend** | `php-mqtt/client`, `laravel/sanctum` | Menghubungkan Laravel ke Mosquitto broker dan menyediakan endpoint API. |

---

### D. Lapisan Antarmuka Web (*Frontend*)

| Teknologi | Peran dalam Sistem |
|---|---|
| **Laravel Blade Templates** | Halaman khusus terpisah sesuai peran: **Petani**, **Admin**, dan **Mitra/ITERA**. |
| **Tailwind CSS** | Desain antarmuka responsif dan ramah layar HP petani maupun desktop admin. |
| **Chart.js** | Grafik interaktif histori sensor rentang 24 jam (`1d`), 7 hari (`7d`), dan 30 hari (`30d`). |
| **Vanilla JavaScript (`Fetch API`)** | Polling status pompa & sensor *real-time*, sinkronisasi *countdown*, dan penyimpanan tab aktif (`localStorage`) saat halaman di-refresh. |
| **FontAwesome 6.4, Bootstrap Icons, Inter** | Ikon visual dan tipografi yang jelas dibaca di luar ruangan. |

---

## 3. Panduan Agronomi Kopi: Kapan Waktu Menyiram & Arti Nilai Sensor

### A. Kapan Waktu Penyiraman Terbaik untuk Tanaman Kopi?

| Waktu | Rekomendasi | Alasan Agronomi |
|---|---|---|
| **Pagi Hari (`06:00 – 07:30 WIB`)** ⭐ | **Sangat Dianjurkan** (Jadwal bawaan: `06:30 WIB`, `15 menit`) | Suhu masih sejuk dan penguapan rendah, sehingga air maksimal diserap akar sebelum fotosintesis siang. |
| **Sore Hari (`16:00 – 17:30 WIB`)** ⭐ | **Dianjurkan saat kemarau** (Jadwal bawaan: `16:30 WIB`) | Memulihkan kelembapan tanah yang hilang akibat panas siang tanpa memicu penguapan berlebih. |
| **Siang Terik (`11:00 – 14:30 WIB`)** | **Hindari** | Air cepat menguap sebelum meresap dan selisih suhu dapat membuat tanaman stres. |
| **Tengah Malam (`21:00 – 04:00 WIB`)** | **Hindari** | Air tertahan hingga pagi meningkatkan risiko jamur dan busuk akar (*root rot*). |
| **Saat Tanah Sudah `≥ 45%` / Hujan Deras** | **Otomatis Dibatalkan / Ditunda 30 Mnt** | Tanah sudah jenuh air; bila baru gejala hujan di API cuaca, sistem menunda 30 menit untuk memastikan apakah hujan benar membasahi tanah (`≥ 45%`). |

> **Durasi Aman Penyiraman:**  
> Rekomendasi irigasi tetes kopi Robusta adalah **15–30 menit** per sesi (atau **45 menit** saat puncak kemarau). Di hardware ESP32 dipasang pengaman batas keras **maksimal 60 menit** per siklus (`MAX_PUMP_DURATION_SEC = 3600` detik).

---

### B. Cara Membaca 7 Parameter Sensor Tanah (`Soil 7-in-1`)

| Parameter | Satuan | Ideal Kopi Robusta | Arti Status di Dashboard | Tindakan Lapangan |
|---|---|---|---|---|
| **1. Kelembapan Air (*Moisture*)** | `% VWC` | **24% – 45%** | • `< 24%`: Tanah Kering<br>• `24–45%`: Cukup Air / Optimal<br>• `> 45%`: Tanah Basah (`soil_threshold`) | Jika `< 24%` nyalakan pompa 15–30 menit. Jika `≥ 45%` **jangan disiram**. |
| **2. Suhu Tanah** | `°C` | **22°C – 28°C** | Suhu zona perakaran (`±20 cm`) | Jika `> 30°C` pada kemarau, lakukan penyiraman pagi/sore untuk menjaga suhu akar. |
| **3. Daya Hantar Listrik (*EC*)** | `µS/cm` | **300 – 1200** *(max 1500)* | Kadar ion garam/pupuk terlarut | Jika `< 300`, hara minim (perlu pemupukan). Jika `> 1500`, hentikan pupuk sementara & bilas air. |
| **4. Keasaman Tanah (*pH*)** | `pH` | **5.5 – 6.5** | Tingkat keasaman tanah kopi | Jika `< 5.0` (terlalu asam), berikan kapur dolomit agar serapan NPK optimal. |
| **5. Nitrogen (`N`)** | `mg/kg` | **> 40** | Nutrisi pembentuk **daun & ranting** | Bila rendah, beri pupuk N (Urea / ZA / kompos). |
| **6. Fosfor (`P`)** | `mg/kg` | **> 30** | Nutrisi **akar & pembungaan** | Dijaga sebelum musim berbunga agar bunga kopi tidak mudah gugur. |
| **7. Kalium (`K`)** | `mg/kg` | **> 50** | Nutrisi **bobot & isi buah kopi** | Krusial saat fase pembesaran buah (*cherry*) agar biji padat. |

---

## 4. Panduan Penggunaan Website & Alat (Petani, Admin, Mitra)

### A. Login & Hak Akses (`https://sitani.id`)
Sistem memiliki **3 peran pengguna (RBAC)** dengan tombol pilih cepat di halaman login:
1. **ADMIN** (`admin@sitani.id` / `12345`): Akses penuh semua tab, konfigurasi pin/threshold alat, ekspor CSV, manajemen jadwal, serta **Pusat Firmware OTA & Rollback**.
2. **PETANI** (`petani@sitani.id` / `12345`): Tampilan sederhana ramah HP untuk melihat kondisi tanah, menyalakan pompa manual, mengatur jam siram otomatis, melihat cuaca, dan mengunduh catatan CSV.
3. **MITRA / ITERA** (`mitra@sitani.id` / `12345`): Tampilan riset **Read-Only** untuk memantau data tanah, status pompa, grafik, dan mengunduh dataset `.csv` tanpa risiko menggeser tombol pompa di kebun.

---

### B. Cara Menggunakan Layar LCD 20x4 di Box Panel Kebun
1. **Mode Standby:** Saat normal, lampu layar LCD **mati** untuk menghemat aki PLTS.
2. **Melihat Data di Kebun:** Tekan tombol push button (`GPIO 23`) **1 kali**. Layar langsung menyala menampilkan 4 baris informasi:
   ```text
   SITANI.ID  07:30 WIB     ← Jam saat ini (WIB)
   Tanah: 28.5%  24.8 C     ← Kelembapan tanah & suhu tanah
   pH: 5.5  EC: 136 uS      ← Keasaman (pH) & kadar pupuk (EC)
   Pompa:OFF   [WF:OK]      ← Status pompa & WiFi (WF:OK / WF:NO)
   ```
   - Saat pompa aktif, baris ke-4 berubah menampilkan hitung mundur langsung: `Pompa:ON (14:50) WF:OK`.
3. **Mematikan Layar:** Tekan tombol 1x lagi untuk mematikan secara manual, atau biarkan selama **30 detik** maka layar **mati otomatis (*Auto-Sleep*)**.

---

### C. Cara Menyalakan Pompa Manual vs Mengatur Jadwal Otomatis

1. **Kendali Pompa Manual (Tab Dashboard Utama):**
   - Ketuk pilihan waktu **15 Menit**, **30 Menit**, atau **60 Menit** *(hanya menandai durasi terpilih; pompa belum menyala)*.
   - Ketuk tombol utama **`Nyalakan Pompa (X Menit)`**.
   - Selama pompa menyala, tombol 15/30/60 menit **otomatis terkunci** agar timer tidak ter-reset tidak sengaja. Untuk mematikan lebih cepat, tekan **`■ HENTIKAN PENYIRAMAN`**.
   - Hitung mundur (*countdown*) dan status pompa otomatis sinkron di layar Admin, Petani, dan Mitra secara bersamaan.

2. **Jadwal Siram Otomatis — Online & Offline (Tab Jadwal Siram):**
   - Pilih jam siram (**WIB**) dan durasi siram (**menit**), atau gunakan tombol cepat *Siram Pagi (06:30)* / *Siram Sore (16:30)*, lalu klik **`Simpan Jam Siram Ini`**.
   - Anda bisa menjeda (*Nonaktif*), mengaktifkan kembali, atau menghapus jadwal kapan saja.
   - **Durasi menit pada Tab Jadwal inilah yang dipakai untuk penyiraman otomatis — baik saat Online maupun saat Offline!** *(Perubahan yang dibuat saat alat offline otomatis terkirim ke ESP32 begitu alat kembali terhubung Wi-Fi sekali saja).*

---

### D. Manajemen Firmware, Riwayat Versi & Rollback (Khusus Admin)
Buka tab **Pengaturan Alat → Pusat Pembaruan Firmware (OTA)**:
1. **Riwayat Firmware Tersimpan:** Seluruh versi yang pernah dibuat/diunggah (`v1.3.0` sampai `v1.9.0`) tercatat rapi di tabel beserta ukuran file dan catatan rilisnya.
2. **Rollback 1-Klik ke Versi Sebelumnya:** Jika ingin kembali ke versi lama (`v1.7.0`, `v1.7.1`, `v1.8.0`, dll.), klik tombol **`Rollback`** pada baris versi tersebut → server langsung mengaktifkan versi itu dan mengirim perintah OTA ke ESP32.
3. **Antrean OTA Saat Alat Offline:** Jika tombol **`Kirim OTA`** atau **`Rollback`** ditekan ketika ESP32 sedang offline, server menyimpan targetnya (`pending_command = 'ota'`). Begitu ESP32 terhubung ke internet kembali, update langsung didorong otomatis.

---

## 5. Cara Kerja Sistem: Baca Lokal 30 Detik, Logging 5 Menit, Anti-Hujan & Offline

### A. Apa Maksud "Baca Lokal 30 Detik, Logging Grafik 5 Menit"?
Agar sistem tetap cepat merespons petani **tanpa** memboroskan memori Flash ESP32 maupun database server, pembacaan sensor dibagi menjadi dua ritme:

1. **Baca Lokal setiap 30 Detik (`SENSOR_READ_INTERVAL_MS = 30000`):**
   - ESP32 membaca probe tanah setiap 30 detik lalu **hanya menimpa 1 variabel sementara di RAM** (`lastSoilData`) — tidak dikirim ke server dan tidak disimpan ke riwayat.
   - Tujuannya: agar saat petani menekan tombol LCD 20x4, angka yang muncul selalu kondisi terbaru (paling lama selisih 30 detik), dan agar proteksi *soil threshold* bekerja memakai kondisi tanah paling baru.
2. **Logging Grafik setiap 5 Menit (`TELEMETRY_LOG_INTERVAL_MS = 300000`):**
   - Setiap **5 menit** (plus 1x saat alat baru *booting*), data sensor dicatat permanen sebagai titik grafik:
     - **Saat Online:** langsung dikirim via MQTT ke server MySQL (`sensor_readings`).
     - **Saat Offline:** disimpan ke memori Flash ESP32 (**LittleFS**) bersama jam RTC DS3231 (`~55 byte/data` = `~15 KB/hari` = `288 titik/hari`), lalu di-upload otomatis ke server begitu Wi-Fi tersambung kembali.

---

### B. Logika Keputusan Saat Jam Jadwal Tiba (*Smart Rain Delay 30 Menit + Sensor Tanah*)

| Skenario Saat Jam Jadwal (misal `06:30 WIB`) | Status Cuaca / Tanah | Hasil Pompa | Penjelasan |
|---|---|---|---|
| **1. Online, Cerah, Tanah Kering** | Tidak hujan & Moisture `< 45%` | **MENYALA** | Server menyalakan pompa sesuai durasi jadwal di DB. |
| **2. Online, API Mendeteksi Hujan (Tanah Kering)** | Open-Meteo `rain > 0.1 mm`, Moisture `< 45%` | **DITUNDA 30 MENIT** | Sistem menunda ke `07:00` lalu mengecek ulang sensor tanah: jika meresap jadi basah (`≥ 45%`) → **batal**; jika API salah / hanya hujan sebentar dan tanah tetap kering (`< 45%`) → **pompa MENYALA**. |
| **3. Online, Tanah Sudah Basah** | Moisture `≥ 45%` | **TIDAK MENYALA** | Langsung dibatalkan oleh sensor tanah fisik (*Ground Truth*); tercatat di *Valve Log* (`Dilewati: Tanah Basah`). |
| **4. Offline, Tanah Kering** | Wi-Fi mati, Moisture `< 45%` | **MENYALA** | ESP32 memakai jam **RTC DS3231** + jadwal NVS menyalakan pompa mandiri. |
| **5. Offline, Tanah Sudah Basah (Hujan)** | Wi-Fi mati, Moisture `≥ 45%` | **TIDAK MENYALA** | Sensor tanah terhubung kabel langsung ke ESP32, jadi proteksi tetap aktif tanpa internet. |
| **6. Petani Tekan Tombol Manual Saat Hujan** | Kondisi apa pun (Online) | **TETAP MENYALA** | Kendali manual selalu mengutamakan keputusan langsung pengguna (*override*). |

---

## 6. Penjelasan Teknis & Arsitektur untuk Dosen / Penguji

```text
[Lapangan / Edge Node: ESP32 v1.9.0]
  ├─ Core 0 (FreeRTOS SensorTask, tiap 30 dtk):
  │    └─ ModbusMaster UART2 → MAX485 RS485 → Probe Soil 7-in-1 (Reg 0x0000..0x0006)
  └─ Core 1 (Main Loop Non-Blocking):
       ├─ Mutex Transfer (portMUX_TYPE) ambil data Core 0 → perbarui LCD & cek log 5 mnt
       ├─ Wire I2C Bus (GPIO 21/22) → RTC DS3231 (NTP Sync) + LCD 20x4 (Button GPIO 23)
       ├─ Storage Lokal → Preferences (NVS jadwal) + LittleFS Ring Buffer (~120 KB)
       ├─ Relay Pompa GPIO 5 (Active HIGH, Boot LOW, Fail-Safe Max 3600 detik di RAM)
       └─ PubSubClient MQTT + HTTP OTA Updater (verifikasi mbedTLS SHA-256)
            │
            ▼ MQTT TCP :1883 (Wi-Fi `SITANI.ID` + fallback)
[Cloud Server VPS: sitani.id]
  ├─ Mosquitto Broker ↔ Supervisor Worker (`php artisan mqtt:listen`)
  ├─ Cron 1 Menit (`sitani:run-schedules`) ↔ Open-Meteo Weather API
  └─ Nginx SSL → Laravel 13.42 (PHP 8.3.6) + MySQL → Dashboard Web (Admin/Petani/Mitra)
```

### Poin Keunggulan Rekayasa (*Engineering Highlights*):
1. **Zero-Latency Actuator via FreeRTOS Core Pinning:** Pembacaan Modbus RS485 (`200–1000 ms` *timeout wait*) diisolasikan di Core 0 sehingga Core 1 tidak pernah terblokir saat menerima perintah ON/OFF MQTT.
2. **I2C Bus Thread-Safety:** Seluruh komunikasi I2C (RTC & LCD) dan LittleFS hanya dijalankan di Core 1 sehingga mencegah tabrakan bus (*I2C collision*) maupun korupsi sistem file.
3. **Anti-Duplikasi Backfill Offline:** Saat ESP32 mengirim ulang paket offline, `MqttListenerCommand` memvalidasi timestamp WIB (abaikan jika `< tahun 2025`), mengonversi ke UTC, dan mengecek jendela waktu `±5 detik` sebelum menyimpan ke MySQL.
4. **Hardware Fail-Safe 3 Lapis:** (a) Booting paksa relay ke `LOW`, (b) Timer mati otomatis lokal di RAM ESP32 (tetap mati meski Wi-Fi putus di tengah penyiraman), dan (c) Shutdown pompa otomatis sebelum proses OTA berjalan.

---

## 7. Pemetaan Pinout & Pemecahan Masalah (*Troubleshooting* Lapangan)

### A. Ringkasan Pinout ESP32

| Komponen | Pin Komponen → Pin ESP32 | Keterangan Penting |
|---|---|---|
| **Relay Pompa** | `IN` → **GPIO 5**, `VCC` → 5V/VIN, `GND` → GND | Active HIGH (`HIGH` = ON, `LOW` = OFF). |
| **Push Button Layar** | Kaki 1 → **GPIO 23**, Kaki 2 → **GND** | Tidak butuh resistor tambahan (*Internal Pull-Up*). |
| **LCD 20x4 I2C & RTC DS3231** | `SDA` → **GPIO 21**, `SCL` → **GPIO 22** | Dipasang paralel; LCD 5V/VIN, RTC 3.3V/5V, Common GND. |
| **RS485 MAX485** | `RO` → **GPIO 16**, `DI` → **GPIO 17**, `DE+RE` → **GPIO 4** | Gunakan daya 5V & Common GND. |
| **Probe Soil 7-in-1** | Cokelat → **+12V DC**, Hitam → **GND Bersama**, Kuning → `A+`, Biru → `B-` | **Jangan hubungkan kabel +12V ke pin ESP32!** Wajib Common GND. |

---

### B. Panduan *Troubleshooting* Cepat

| Masalah di Lapangan | Kemungkinan Penyebab | Cara Mengatasi |
|---|---|---|
| **Layar LCD menyala biru tapi tidak ada tulisan** | Kontras belum disetel atau alamat I2C berbeda | Putar potensiometer/trimpot biru di belakang modul I2C LCD dengan obeng kecil; periksa kabel SDA (`21`) & SCL (`22`). |
| **Di web tertulis `Sensor Terputus (Offline)`** | Hotspot belum aktif atau salah nama/password | Pastikan router/hotspot aktif dengan SSID **`SITANI.ID`** dan password **`sitani2026`** (atau jaringan cadangan `Dito`). |
| **Nilai sensor di LCD/Web tetap `0` / `--.-`** | Daya 12V probe mati, kabel `A+/B-` terbalik, atau tidak Common GND | Pastikan aki/adaptor 12V menyala, tukar jika `A+` dan `B-` terbalik, dan pastikan kabel GND aki terhubung ke GND ESP32. |
| **Jam jadwal offline meleset** | Baterai koin RTC DS3231 habis atau belum pernah sync NTP | Ganti baterai CR2032 di modul DS3231, lalu sambungkan ESP32 ke Wi-Fi 1x agar NTP otomatis memperbarui jam RTC. |
| **OTA tertunda saat alat offline** | Alat belum terhubung Wi-Fi setelah perintah dikirim | Cukup nyalakan Wi-Fi agar ESP32 terhubung sekali; server otomatis mengirim antrean OTA saat status `ONLINE` diterima. |

---

## 8. Tanya Jawab Penting (FAQ Petani & Sidang/Presentasi)

1. **Q: Kenapa saat menekan angka 15, 30, atau 60 Menit, pompa tidak langsung hidup?**  
   **A:** Sengaja dipisah (*Decoupled UX*) agar petani tidak menyalakan pompa secara tidak sengaja saat menggulir layar HP. Tekan pilihan menit terlebih dahulu, lalu tekan tombol utama **"Nyalakan Pompa (X Menit)"**. Saat pompa sedang aktif, tombol preset dikunci agar waktu tidak berubah sendiri.

2. **Q: Jika listrik PLTS padam saat pompa sedang menyala, apakah saat hidup lagi pompa langsung nyembur?**  
   **A:** Tidak. Baris pertama firmware saat booting (`setupRelaySafe()`) memaksa pin relay GPIO 5 ke kondisi mati (`LOW`) sehingga aman dari penyiraman liar.

3. **Q: Jika Wi-Fi mati berhari-hari, apakah jadwal siram dan grafik tetap jalan?**  
   **A:** Ya. Jadwal berjalan menggunakan **RTC DS3231** + data jadwal di **NVS Flash** (sesuai jam & durasi menit terakhir yang pernah diatur di dashboard), tetap ditahan oleh **Sensor Tanah fisik** bila kelembapan `≥ 45%`, dan data sensor tetap disimpan tiap **5 menit** ke memori **LittleFS** hingga Wi-Fi kembali menyala.

4. **Q: Apakah harus menambah sensor hujan fisik (*raindrop module*)?**  
   **A:** Tidak wajib untuk tahap saat ini, karena sistem sudah memadukan **Data Cuaca Online (Open-Meteo)** + **Sensor Tanah fisik (`≥ 45%`)**. Sensor hujan fisik baru diperlukan sebagai tambahan opsional apabila ingin mendeteksi rintik hujan instan secara lokal ketika alat dalam keadaan *offline* total sebelum air meresap ke kedalaman probe 20 cm.

5. **Q: Apa bedanya "baca lokal 30 detik" dengan "logging 5 menit"?**  
   **A:** Baca lokal tiap 30 detik hanya memperbarui 1 variabel di RAM agar LCD dan pengaman tanah selalu aktual, sedangkan logging tiap 5 menit baru menuliskan/mengirimkan data permanen ke database atau LittleFS supaya memori alat dan server tetap hemat.
