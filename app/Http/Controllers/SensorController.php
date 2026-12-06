<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Device;
use App\Models\PowerReading;
use App\Models\SensorReading;
use App\Models\ValveLog;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SensorController extends Controller
{
    // Menerima data POST dari ESP32 (Mendukung Sensor Tanah 7-in-1 RS485 Modbus)
    public function store(Request $request)
    {
        $request->validate([
            'device_code' => 'required|exists:devices,device_code',
            'moisture' => 'required|numeric',
            'temperature' => 'required|numeric',
            'ec' => 'required|numeric',
            'ph' => 'nullable|numeric',
            'nitrogen' => 'nullable|numeric',
            'phosphorus' => 'nullable|numeric',
            'potassium' => 'nullable|numeric',
        ]);

        $device = Device::where('device_code', $request->device_code)->first();

        $reading = SensorReading::create([
            'device_id' => $device->id,
            'moisture' => $request->moisture,
            'temperature' => $request->temperature,
            'ec' => $request->ec,
            'ph' => $request->input('ph'),
            'nitrogen' => $request->input('nitrogen'),
            'phosphorus' => $request->input('phosphorus'),
            'potassium' => $request->input('potassium'),
        ]);

        $device->update([
            'status' => 'online',
            'last_seen' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Data sensor 7-in-1 Modbus berhasil disimpan!',
            'data' => $reading
        ], 200);
    }

    // Mengambil data sensor terbaru 7-in-1 untuk kartu dashboard secara Real-time
    public function getLatest(Request $request)
    {
        $requestedCode = $request->query('device_code');
        $device = $requestedCode ? Device::where('device_code', $requestedCode)->first() : null;
        
        if (!$device) {
            $device = Device::orderByDesc('last_seen')->first() ?? Device::first();
        }

        if (!$device) {
            return response()->json([
                'status' => 'error',
                'message' => 'Device not found',
            ], 404);
        }

        $latest = SensorReading::where('device_id', $device->id)->latest()->first();
        $isOnline = $device->isOnline();
        $hasFreshNetworkStatus = $device->hasFreshNetworkStatus();
        $dataFreshnessWindow = max(90, ((int) ($device->interval_sec ?? 30) * 2) + 15);
        $now = now();
        $hasFreshSensorData = $isOnline
            && $latest !== null
            && $latest->created_at->greaterThanOrEqualTo($now->copy()->subSeconds($dataFreshnessWindow))
            && $latest->created_at->lessThanOrEqualTo($now);

        $rssi = $hasFreshNetworkStatus ? $device->wifi_rssi : null;
        $wifiStrength = 'Belum ada data';
        if ($rssi !== null) {
            $wifiStrength = match (true) {
                $rssi < -80 => 'Lemah',
                $rssi < -70 => 'Cukup',
                $rssi < -60 => 'Bagus',
                default => 'Sangat Baik',
            };
        }

        $isOn = (int)($device->pump_status ?? 0) === 1;
        $remainingSeconds = 0;
        if ($isOn && $device->pump_turn_off_at) {
            if ($now->greaterThanOrEqualTo($device->pump_turn_off_at)) {
                $device->pump_status = 0;
                $device->pump_duration = null;
                $device->pump_turn_off_at = null;
                $device->save();
                $isOn = false;
            } else {
                $remainingSeconds = max(0, $now->diffInSeconds($device->pump_turn_off_at, false));
            }
        }

        return response()->json([
            'status' => 'success',
            'device_code' => $device->device_code,
            'is_online' => $isOnline,
            'last_seen' => $device->last_seen
                ? $device->last_seen->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB'
                : 'Belum pernah aktif',
            'last_seen_diff' => $device->isOnline()
                ? $device->last_seen->diffForHumans()
                : 'Offline',
            'data_available' => $latest !== null,
            'data_is_fresh' => $hasFreshSensorData,
            'data_updated_at' => $latest
                ? $latest->created_at->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB'
                : null,
            'data_updated_diff' => $latest?->created_at?->diffForHumans(),
            'available_parameters' => [
                'moisture' => $latest !== null && $latest->moisture !== null,
                'temperature' => $latest !== null && $latest->temperature !== null,
                'ec' => $latest !== null && $latest->ec !== null,
                'ph' => $latest !== null && $latest->ph !== null,
                'nitrogen' => $latest !== null && $latest->nitrogen !== null,
                'phosphorus' => $latest !== null && $latest->phosphorus !== null,
                'potassium' => $latest !== null && $latest->potassium !== null,
            ],
            'wifi' => [
                'ssid_configured' => $device->wifi_ssid,
                'available' => $hasFreshNetworkStatus,
                'rssi' => $rssi,
                'strength' => $wifiStrength,
            ],
            'ip_address' => $hasFreshNetworkStatus ? $device->ip_address : null,
            'mac_address' => $hasFreshNetworkStatus ? $device->mac_address : null,
            'firmware_version' => $hasFreshNetworkStatus ? $device->firmware_version : null,
            // 7 Parameter Modbus RS485 Sensor Tanah Kopi
            'moisture' => $latest?->moisture !== null ? round($latest->moisture, 1) : 0,
            'temperature' => $latest?->temperature !== null ? round($latest->temperature, 1) : 0,
            'ec' => $latest?->ec !== null ? round($latest->ec, 0) : 0,
            'ph' => $latest?->ph !== null ? round($latest->ph, 1) : 0,
            'nitrogen' => $latest?->nitrogen !== null ? round($latest->nitrogen, 0) : 0,
            'phosphorus' => $latest?->phosphorus !== null ? round($latest->phosphorus, 0) : 0,
            'potassium' => $latest?->potassium !== null ? round($latest->potassium, 0) : 0,
            // Status Pompa & Jadwal
            'pump_status' => $isOn ? 1 : 0,
            'pump_duration' => $device->pump_duration ?? null,
            'pump_turn_off_at' => $device->pump_turn_off_at ? $device->pump_turn_off_at->copy()->timezone('Asia/Jakarta')->format('H:i') : null,
            'remaining_seconds' => $remainingSeconds,
            'auto_irrigation' => (bool)($device->auto_irrigation ?? true),
            // Telemetri Energi PLTS & Baterai (Deye / Solarman Cloud)
            'plts' => $this->formatPltsPayload($device),
        ], 200);
    }

    private function formatPltsPayload(Device $device): array
    {
        $latestPower = PowerReading::where('device_id', $device->id)->latest('id')->first();
        $refTime = $latestPower?->source_collected_at ?? $latestPower?->created_at;
        $isFresh = $refTime !== null
            && $refTime->greaterThanOrEqualTo(now()->subMinutes(20));

        return [
            'configured' => $device->hasPltsConfigured(),
            'provider' => $device->plts_provider ?: 'deye_cloud',
            'inverter_sn' => $device->plts_inverter_sn ?: '2605282430',
            'logger_sn' => $device->plts_logger_sn ?: '1245104467',
            'available' => $latestPower !== null,
            'is_fresh' => $isFresh,
            'updated_at' => $refTime
                ? $refTime->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
                : null,
            'updated_diff' => $refTime?->diffForHumans(),
            'last_sync_at' => $device->plts_last_sync_at
                ? $device->plts_last_sync_at->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
                : null,
            'last_error' => $device->plts_last_error,
            'battery_soc' => $latestPower?->battery_soc !== null ? round($latestPower->battery_soc, 1) : null,
            'battery_voltage' => $latestPower?->battery_voltage !== null ? round($latestPower->battery_voltage, 1) : null,
            'battery_current' => $latestPower?->battery_current !== null ? round($latestPower->battery_current, 1) : null,
            'battery_charge_power' => $latestPower?->battery_charge_power !== null ? round($latestPower->battery_charge_power, 0) : null,
            'battery_discharge_power' => $latestPower?->battery_discharge_power !== null ? round($latestPower->battery_discharge_power, 0) : null,
            'battery_status' => $latestPower?->battery_status ?? 'Standby',
            'pv_power' => $latestPower?->pv_power !== null ? round($latestPower->pv_power, 0) : null,
            'load_power' => $latestPower?->load_power !== null ? round($latestPower->load_power, 0) : null,
            'grid_power' => $latestPower?->grid_power !== null ? round($latestPower->grid_power, 0) : null,
            'daily_pv_kwh' => $latestPower?->daily_pv_kwh !== null ? round($latestPower->daily_pv_kwh, 2) : null,
            'daily_charge_kwh' => $latestPower?->daily_charge_kwh !== null ? round($latestPower->daily_charge_kwh, 2) : null,
            'daily_discharge_kwh' => $latestPower?->daily_discharge_kwh !== null ? round($latestPower->daily_discharge_kwh, 2) : null,
            'daily_load_kwh' => $latestPower?->daily_load_kwh !== null ? round($latestPower->daily_load_kwh, 2) : null,
            'device_state' => $latestPower?->device_state,
        ];
    }

    // Mengambil riwayat data daya & baterai PLTS (1d, 7d, 30d)
    public function getPowerHistory(Request $request)
    {
        $deviceCode = $request->query('device_code', 'SITANI-01');
        $range = $request->query('range', '1d');

        $query = PowerReading::whereHas('device', function ($q) use ($deviceCode) {
            $q->where('device_code', $deviceCode);
        });

        if ($range === '7d' || $range === '7days') {
            $query->where('created_at', '>=', now()->subDays(7));
            $dateFormat = 'd M H:i';
            $limit = 120;
        } elseif ($range === '30d' || $range === '1month') {
            $query->where('created_at', '>=', now()->subDays(30));
            $dateFormat = 'd M';
            $limit = 160;
        } else {
            $query->where('created_at', '>=', now()->subHours(24));
            $dateFormat = 'H:i';
            $limit = 80;
        }

        $readings = $query->orderByDesc('created_at')->take($limit)->get()->reverse()->values();

        $labels = $readings->map(function ($item) use ($dateFormat) {
            $ts = $item->source_collected_at ?? $item->created_at;

            return $ts->copy()->timezone('Asia/Jakarta')->format($dateFormat);
        });

        return response()->json([
            'status' => 'success',
            'range' => $range,
            'labels' => $labels,
            'data' => [
                'battery_soc' => $readings->map(fn ($r) => $r->battery_soc ?? 0),
                'pv_power' => $readings->map(fn ($r) => $r->pv_power ?? 0),
                'battery_charge_power' => $readings->map(fn ($r) => $r->battery_charge_power ?? 0),
                'battery_discharge_power' => $readings->map(fn ($r) => $r->battery_discharge_power ?? 0),
                'load_power' => $readings->map(fn ($r) => $r->load_power ?? 0),
            ],
        ]);
    }

    // Mengambil riwayat data sensor untuk Chart.js (dengan filter: 1d, 7d, 30d)
    public function getHistory(Request $request)
    {
        $deviceCode = $request->query('device_code', 'SITANI-01');
        $range = $request->query('range', '1d'); // Pilihan: '1d', '7d', '30d'

        $query = SensorReading::whereHas('device', function ($q) use ($deviceCode) {
            $q->where('device_code', $deviceCode);
        });

        // Terapkan filter rentang waktu
        if ($range === '7d' || $range === '7days') {
            $query->where('created_at', '>=', now()->subDays(7));
            $dateFormat = 'd M H:i';
            $limit = 70;
        } elseif ($range === '30d' || $range === '1month') {
            $query->where('created_at', '>=', now()->subDays(30));
            $dateFormat = 'd M';
            $limit = 100;
        } else {
            // Default: 1 hari (24 Jam Terakhir)
            $query->where('created_at', '>=', now()->subHours(24));
            $dateFormat = 'H:i';
            $limit = 40;
        }

        $readings = $query->orderBy('created_at', 'desc')->take($limit)->get()->reverse()->values();

        $labels = $readings->map(function ($item) use ($dateFormat) {
            return $item->created_at->copy()->timezone('Asia/Jakarta')->format($dateFormat);
        });

        return response()->json([
            'status' => 'success',
            'range' => $range,
            'labels' => $labels,
            'data' => [
                'moisture' => $readings->pluck('moisture'),
                'temperature' => $readings->pluck('temperature'),
                'ec' => $readings->pluck('ec'),
                'ph' => $readings->map(fn($r) => $r->ph ?? 0),
                'nitrogen' => $readings->map(fn($r) => $r->nitrogen ?? 0),
                'phosphorus' => $readings->map(fn($r) => $r->phosphorus ?? 0),
                'potassium' => $readings->map(fn($r) => $r->potassium ?? 0),
            ]
        ]);
    }

    // Mengambil Log Riwayat Penyiraman Real-time (Valve Logs)
    public function getValveLogs(Request $request, $code = 'SITANI-01')
    {
        $deviceCode = $request->query('device_code', $code);
        $device = Device::where('device_code', $deviceCode)->first();

        if (!$device) {
            return response()->json(['status' => 'error', 'message' => 'Device not found'], 404);
        }

        $logs = ValveLog::where(function ($query) use ($device, $deviceCode) {
            $query->where('device_id', $device->id)
                ->orWhere('device_code', $deviceCode);
        })
            ->orderByDesc('started_at')
            ->orderByDesc('created_at')
            ->take(10)
            ->get();

        $formatted = $logs->map(function ($log) {
            return [
                'id' => $log->id,
                'time' => $log->started_at
                    ? $log->started_at->copy()->timezone('Asia/Jakarta')->format('d M, H:i') . ' WIB'
                    : $log->created_at->copy()->timezone('Asia/Jakarta')->format('d M, H:i') . ' WIB',
                'duration' => $log->duration ?? '15 menit',
                'source' => $log->source ?? 'IoT Otomatis',
                'triggered_by' => $log->triggered_by ?? '-',
                'status' => $log->status ?? 'OFF',
            ];
        });

        return response()->json([
            'status' => 'success',
            'logs' => $formatted
        ]);
    }

    // Dipanggil oleh ESP32 untuk cek status pompa
    public function getPumpStatus($code)
    {
        $device = Device::where('device_code', $code)->first();
        if (!$device) {
            $device = Device::orderByDesc('last_seen')->first();
        }

        if (!$device) {
            return response()->json(['message' => 'Device not found'], 404);
        }

        $now = now();
        $isOn = (int)($device->pump_status ?? 0) === 1;
        $remainingSeconds = 0;

        // Auto-turn off jika waktu pump_turn_off_at sudah lewat
        if ($isOn && $device->pump_turn_off_at) {
            if ($now->greaterThanOrEqualTo($device->pump_turn_off_at)) {
                $device->pump_status = 0;
                $device->pump_duration = null;
                $device->pump_turn_off_at = null;
                $device->save();
                $isOn = false;
            } else {
                $remainingSeconds = max(0, $now->diffInSeconds($device->pump_turn_off_at, false));
            }
        }

        return response()->json([
            'status' => 'success',
            'device_code' => $device->device_code,
            'pump_status' => $isOn ? 1 : 0,
            'remaining_seconds' => $remainingSeconds,
            'turn_off_at' => $device->pump_turn_off_at ? $device->pump_turn_off_at->toIso8601String() : null
        ]);
    }

    // Dipanggil dari Web Dashboard saat tombol pompa diklik (ON / OFF)
    public function updatePumpStatus(Request $request)
    {
        // Normalisasi nama field input
        $requestedStatus = $request->input('pump_status', $request->input('status'));
        $duration = $request->input('duration', $request->input('duration_minutes', 15));
        $deviceCode = $request->input('device_code');

        if ($requestedStatus === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Status pompa wajib dikirim (0 atau 1).'
            ], 422);
        }

        $device = Device::where('device_code', $deviceCode)->first();
        if (!$device) {
            $device = Device::orderByDesc('last_seen')->first();
        }

        $statusInt = (int)$requestedStatus;
        $device->pump_status = $statusInt;
        $durationInt = (int)$duration;

        if ($statusInt == 1) {
            $device->pump_duration = $durationInt;
            $device->pump_turn_off_at = now()->addMinutes($durationInt);

            ValveLog::create([
                'device_id' => $device->id,
                'device_code' => $device->device_code,
                'status' => 'ON',
                'duration' => $durationInt . ' menit',
                'source' => 'Manual Web',
                'triggered_by' => auth()->check() ? auth()->user()->name : ($request->input('user_name', 'Petani')),
                'started_at' => now(),
            ]);
        } else {
            $device->pump_duration = null;
            $device->pump_turn_off_at = null;

            ValveLog::create([
                'device_id' => $device->id,
                'device_code' => $device->device_code,
                'status' => 'OFF',
                'duration' => 'Dimatikan Manual',
                'source' => 'Manual Web',
                'triggered_by' => auth()->check() ? auth()->user()->name : ($request->input('user_name', 'Petani')),
                'started_at' => now(),
                'stopped_at' => now(),
            ]);
        }

        $device->save();

        // Publish perintah MQTT ke ESP32 agar relay pompa merespon secara instan
        try {
            $mqttHost = env('MQTT_HOST', '127.0.0.1');
            $mqttPort = (int)env('MQTT_PORT', 1883);
            $mqtt = new \PhpMqtt\Client\MqttClient($mqttHost, $mqttPort, 'sitani_web_pump_' . uniqid());
            $settings = (new \PhpMqtt\Client\ConnectionSettings)->setKeepAliveInterval(10);
            $mqtt->connect($settings, true);

            $payload = json_encode([
                'device_id' => $device->device_code,
                'command'   => $statusInt == 1 ? 'ON' : 'OFF',
                'duration'  => $statusInt == 1 ? ($durationInt * 60) : 0,
                'user'      => auth()->check() ? auth()->user()->name : 'Petani',
                'timestamp' => now()->toISOString()
            ]);

            $mqtt->publish('sitani/kebun1/pump/command', $payload, 0);
            $mqtt->disconnect();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Gagal publish MQTT pompa: " . $e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'message' => $statusInt == 1
                ? "Pompa berhasil dinyalakan selama {$durationInt} menit!"
                : "Pompa berhasil dimatikan.",
            'pump_status' => (int)$device->pump_status,
            'remaining_seconds' => $statusInt == 1 ? ($durationInt * 60) : 0,
            'turn_off_at' => $device->pump_turn_off_at ? $device->pump_turn_off_at->toIso8601String() : null
        ]);
    }

    // Unduh Data Sensor 7-in-1 dalam format CSV
    public function exportCsv(Request $request)
    {
        $deviceCode = $request->query('device_code', 'SITANI-01');
        $fileName = 'sitani-sensor-7in1-' . $deviceCode . '-' . now()->format('Ymd_His') . '.csv';

        $readings = SensorReading::whereHas('device', function ($q) use ($deviceCode) {
            $q->where('device_code', $deviceCode);
        })->orderBy('created_at', 'desc')->get();

        $headers = [
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename={$fileName}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($readings, $deviceCode) {
            $file = fopen('php://output', 'w');
            // Menulis UTF-8 BOM untuk kompatibilitas Microsoft Excel
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header kolom CSV
            fputcsv($file, [
                'ID',
                'Waktu Pengukuran (WIB)',
                'Kode Perangkat',
                'Kelembapan Tanah (% VWC)',
                'Suhu Tanah (°C)',
                'Daya Hantar EC (µS/cm)',
                'Derajat Keasaman (pH)',
                'Nitrogen N (mg/kg)',
                'Fosfor P (mg/kg)',
                'Kalium K (mg/kg)'
            ]);

            foreach ($readings as $row) {
                fputcsv($file, [
                    $row->id,
                    $row->created_at->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                    $deviceCode,
                    $row->moisture,
                    $row->temperature,
                    $row->ec,
                    $row->ph ?? 6.2,
                    $row->nitrogen ?? 45,
                    $row->phosphorus ?? 32,
                    $row->potassium ?? 58,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // Dipanggil oleh ESP32 untuk mengambil konfigurasi perangkat (WiFi, MQTT, Threshold, OTA)
    public function getDeviceConfig($code)
    {
        $device = Device::where('device_code', $code)->first();

        if (!$device) {
            return response()->json(['status' => 'error', 'message' => 'Device not found'], 404);
        }

        $activeFirmware = \App\Models\Firmware::where('is_active', true)->latest()->first()
            ?? \App\Models\Firmware::latest()->first();

        return response()->json([
            'status' => 'success',
            'device_code' => $device->device_code,
            'name' => $device->name,
            'location' => $device->location,
            'wifi' => [
                'ssid' => $device->wifi_ssid,
                'password' => $device->wifi_password,
                'backup_ssid' => $device->wifi_backup_ssid,
                'backup_password' => $device->wifi_backup_password,
                'mode' => $device->wifi_mode ?? 'sta',
            ],
            'mqtt' => [
                'server' => $device->mqtt_server,
                'port' => $device->mqtt_port ?? 1883,
                'user' => $device->mqtt_user,
                'pass' => $device->mqtt_pass,
            ],
            'telemetry' => [
                'interval_sec' => $device->interval_sec ?? 30,
            ],
            'irrigation' => [
                'soil_threshold' => $device->soil_threshold ?? 45,
                'soil_target' => $device->soil_target ?? 75,
                'auto_irrigation' => (bool)$device->auto_irrigation,
                'duration_min' => $device->irrigation_duration ?? 15,
            ],
            // Parameter Modbus RS485 Ambang Batas
            'sensor_7in1_limits' => [
                'ph_min' => $device->ph_min ?? 5.5,
                'ph_max' => $device->ph_max ?? 6.5,
                'temp_max' => $device->temp_max ?? 35.0,
                'ec_min' => $device->ec_min ?? 300,
                'ec_max' => $device->ec_max ?? 1500,
                'nitrogen_target' => $device->nitrogen_target ?? 40,
                'phosphorus_target' => $device->phosphorus_target ?? 30,
                'potassium_target' => $device->potassium_target ?? 50,
            ],
            'pump_status' => (int)($device->pump_status ?? 0),
            'pending_command' => $device->pending_command,
            'active_firmware' => $activeFirmware ? [
                'version' => $activeFirmware->version,
                'download_url' => asset('storage/' . $activeFirmware->file_path),
                'file_size' => $activeFirmware->file_size,
            ] : null,
        ]);
    }

    // Dipanggil oleh ESP32 untuk pembaruan status heartbeat telemetri (IP, RSSI, MAC, Firmware)
    public function updateDeviceStatus(Request $request, $code)
    {
        $device = Device::where('device_code', $code)->first();

        if (!$device) {
            return response()->json(['status' => 'error', 'message' => 'Device not found'], 404);
        }

        $updateData = [
            'status' => 'online',
            'last_seen' => now(),
        ];

        $hasNetworkStatus = $request->filled('wifi_rssi')
            && $request->filled('ip_address')
            && $request->filled('mac_address');

        if ($request->filled('wifi_rssi')) {
            $updateData['wifi_rssi'] = (int)$request->wifi_rssi;
        }
        if ($request->filled('ip_address')) {
            $updateData['ip_address'] = $request->ip_address;
        }
        if ($request->filled('mac_address')) {
            $updateData['mac_address'] = $request->mac_address;
        }
        if ($request->filled('firmware_version')) {
            $updateData['firmware_version'] = $request->firmware_version;
        }
        if ($hasNetworkStatus) {
            $updateData['network_status_at'] = now();
        }
        if ($request->filled('cleared_command') && $request->cleared_command === $device->pending_command) {
            $updateData['pending_command'] = null;
        }

        $device->update($updateData);

        return response()->json([
            'status' => 'success',
            'message' => 'Status perangkat berhasil diperbarui',
            'pending_command' => $device->pending_command,
        ]);
    }

    public function processLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $remember = $request->boolean('remember');

        if (auth()->attempt($credentials, $remember)) {
            $request->session()->regenerate();

            $user = auth()->user();
            if ($user->role === 'admin') {
                return redirect()->intended('/admin/dashboard');
            }
            if ($user->role === 'mitra') {
                return redirect()->intended('/mitra/dashboard');
            }

            return redirect()->intended('/dashboard');
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi tidak cocok. Silakan coba lagi.',
        ])->onlyInput('email');
    }
}
