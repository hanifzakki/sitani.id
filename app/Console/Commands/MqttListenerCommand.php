<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;
use App\Http\Controllers\AdminController;
use App\Models\Device;
use App\Models\Firmware;
use App\Models\SensorReading;
use App\Models\ValveLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MqttListenerCommand extends Command
{
    protected $signature = 'mqtt:listen';
    protected $description = 'Listen to SITANI MQTT topics and store sensor/device telemetries to database';

    public function handle()
    {
        $server   = env('MQTT_HOST', '127.0.0.1');
        $port     = (int) env('MQTT_PORT', 1883);
        $clientId = 'sitani_laravel_listener_' . uniqid();

        $this->info("Connecting to Mosquitto at {$server}:{$port} with client {$clientId}...");

        try {
            $mqtt = new MqttClient($server, $port, $clientId);
            $settings = (new ConnectionSettings)->setKeepAliveInterval(60);

            $mqtt->connect($settings, true);
            $this->info("Connected successfully! Subscribing to topics...");

            // 1. Topic sensor: sitani/+/sensor
            $mqtt->subscribe('sitani/+/sensor', function (string $topic, string $message) {
                $this->handleSensorMessage($topic, $message);
            }, 0);

            // 2. Topic status: sitani/+/status
            $mqtt->subscribe('sitani/+/status', function (string $topic, string $message) {
                $this->handleStatusMessage($topic, $message);
            }, 0);

            // 3. Topic pump status: sitani/+/pump/status
            $mqtt->subscribe('sitani/+/pump/status', function (string $topic, string $message) {
                $this->handlePumpMessage($topic, $message);
            }, 0);

            $this->info("MQTT listener is active and waiting for packets from ESP32...");
            $mqtt->loop(true);
        } catch (\Throwable $e) {
            $this->error("MQTT Error: " . $e->getMessage());
            Log::error("MQTT Error: " . $e->getMessage());
            return 1;
        }

        return 0;
    }

    private function handleSensorMessage(string $topic, string $message)
    {
        $this->line("[SENSOR] Received: {$message}");
        $data = json_decode($message, true);
        if (!$data) return;

        $deviceCode = $data['device_id'] ?? $data['device_code'] ?? 'SITANI-01';
        $device = Device::firstOrCreate(
            ['device_code' => $deviceCode],
            [
                'name' => 'Kebun Kopi ESP32',
                'location' => 'Air Naningan, Tanggamus',
                'status' => 'online',
                'pump_status' => 0
            ]
        );

        $sensorUpdate = [
            'status'    => 'online',
            'last_seen' => now(),
        ];
        if (isset($data['wifi_rssi']) || isset($data['ip']) || isset($data['ip_address'])) {
            $sensorUpdate['network_status_at'] = now();
            if (isset($data['wifi_rssi'])) $sensorUpdate['wifi_rssi'] = $data['wifi_rssi'];
            if (isset($data['ip']) || isset($data['ip_address'])) $sensorUpdate['ip_address'] = $data['ip_address'] ?? $data['ip'];
            if (!empty($data['wifi_ssid'])) $sensorUpdate['wifi_ssid'] = $data['wifi_ssid'];
            if (!empty($data['firmware_version'])) $sensorUpdate['firmware_version'] = $data['firmware_version'];
        }
        $device->update($sensorUpdate);

        $createdAt = now();
        if (!empty($data['timestamp'])) {
            try {
                $parsed = Carbon::parse($data['timestamp'], 'Asia/Jakarta')->setTimezone(config('app.timezone', 'UTC'));
                // Guard: abaikan timestamp RTC yang belum tersinkron (< tahun 2025) atau jauh di masa depan
                if ($parsed->year >= 2025 && $parsed->lte(now()->addMinutes(10))) {
                    $createdAt = $parsed;
                }
            } catch (\Throwable $e) {
                $createdAt = now();
            }
        }

        // Hindari duplikasi data jika paket offline dikirim ulang
        $exists = SensorReading::where('device_id', $device->id)
            ->whereBetween('created_at', [$createdAt->copy()->subSeconds(5), $createdAt->copy()->addSeconds(5)])
            ->exists();

        if (!$exists) {
            SensorReading::create([
                'device_id'   => $device->id,
                'moisture'    => $data['moisture'] ?? 0,
                'temperature' => $data['temperature'] ?? 0,
                'ec'          => $data['ec'] ?? 0,
                'ph'          => $data['ph'] ?? 6.5,
                'nitrogen'    => $data['nitrogen'] ?? 0,
                'phosphorus'  => $data['phosphorus'] ?? 0,
                'potassium'   => $data['potassium'] ?? 0,
                'created_at'  => $createdAt,
            ]);
            $this->line("[SENSOR] Inserted reading ({$createdAt->toDateTimeString()}) for device ID: {$device->id}");
        } else {
            $this->line("[SENSOR] Duplicate buffered reading skipped ({$createdAt->toDateTimeString()}).");
        }
    }

    private function handleStatusMessage(string $topic, string $message)
    {
        $this->line("[STATUS] Received: {$message}");
        $data = json_decode($message, true);
        if (!$data) return;

        $deviceCode = $data['device_id'] ?? $data['device_code'] ?? 'SITANI-01';
        $device = Device::where('device_code', $deviceCode)->first();
        if ($device) {
            $device->update([
                'status'            => 'online',
                'last_seen'         => now(),
                'network_status_at' => now(),
                'firmware_version'  => $data['firmware_version'] ?? $device->firmware_version,
                'wifi_rssi'         => $data['wifi_rssi'] ?? $device->wifi_rssi,
                'wifi_ssid'         => !empty($data['wifi_ssid']) ? $data['wifi_ssid'] : $device->wifi_ssid,
                'ip_address'        => $data['ip_address'] ?? $data['ip'] ?? $device->ip_address,
                'mac_address'       => $data['mac_address'] ?? $data['mac'] ?? $device->mac_address,
            ]);

            // Sinkronkan jadwal otomatis ke NVS ESP32 saat perangkat baru konek MQTT
            if (!empty($data['sync_sched'])) {
                AdminController::publishSchedulesToDevice($device);
            }

            // Jika sebelumnya Admin menjadwalkan OTA saat alat offline, kirim OTA otomatis sekarang
            if ($device->pending_command === 'ota') {
                $activeFw = Firmware::where('is_active', true)->latest()->first() ?? Firmware::latest()->first();
                if ($activeFw && $device->firmware_version !== $activeFw->version) {
                    if (AdminController::publishOtaCommand($device, $activeFw)) {
                        $device->update(['pending_command' => null]);
                        $this->line("[OTA AUTO] Sent queued firmware {$activeFw->version} to {$deviceCode}");
                    }
                } else {
                    $device->update(['pending_command' => null]);
                }
            }
        }
    }

    private function handlePumpMessage(string $topic, string $message)
    {
        $this->line("[PUMP] Received: {$message}");
        $data = json_decode($message, true);
        if (!$data) return;

        $deviceCode = $data['device_id'] ?? $data['device_code'] ?? 'SITANI-01';
        $device = Device::where('device_code', $deviceCode)->first();
        if ($device) {
            $relayState = strtoupper($data['relay_state'] ?? '');
            $isOn = ($relayState === 'ON' || $relayState === '1' || ($data['pump_status'] ?? null) == 1) ? 1 : 0;
            
            $updateData = [
                'pump_status' => $isOn,
                'status'      => 'online',
                'last_seen'   => now(),
            ];

            if ($isOn && isset($data['remaining_seconds']) && $data['remaining_seconds'] > 0) {
                $updateData['pump_duration'] = ceil($data['remaining_seconds'] / 60);
                $updateData['pump_turn_off_at'] = now()->addSeconds((int)$data['remaining_seconds']);
            } elseif (!$isOn) {
                $updateData['pump_duration'] = null;
                $updateData['pump_turn_off_at'] = null;
            }

            $device->update($updateData);

            try {
                ValveLog::create([
                    'device_id'    => $device->id,
                    'device_code'  => $device->device_code,
                    'status'       => $isOn ? 'ON' : 'OFF',
                    'duration'     => isset($data['remaining_seconds']) ? ceil($data['remaining_seconds'] / 60) . ' menit' : ($isOn ? '15 menit' : 'Dimatikan'),
                    'source'       => 'ESP32 MQTT Sync',
                    'triggered_by' => $data['trigger'] ?? 'ESP32 Hardware',
                    'started_at'   => $isOn ? now() : null,
                    'stopped_at'   => !$isOn ? now() : null,
                ]);
            } catch (\Throwable $e) {
                Log::warning("Gagal catat ValveLog dari MQTT: " . $e->getMessage());
            }
        }
    }
}
