<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Models\Schedule;
use App\Models\SensorReading;
use App\Models\ValveLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class RunIrrigationSchedulesCommand extends Command
{
    protected $signature = 'sitani:run-schedules';
    protected $description = 'Execute active watering schedules with Smart Rain Delay and soil moisture ground-truth verification';

    private const RAIN_DELAY_MINUTES = 30;

    public function handle(): int
    {
        $nowWib = now('Asia/Jakarta');
        $currentHm = $nowWib->format('H:i');
        $currentDateHm = $nowWib->format('Y-m-d H:i');
        $dateHmKey = $nowWib->format('Ymd_Hi');

        $allActive = Schedule::with('device')->where('is_active', true)->get();
        if ($allActive->isEmpty()) {
            return 0;
        }

        $weatherStatus = null;

        foreach ($allActive as $schedule) {
            $device = $schedule->device;
            if (!$device || $device->auto_irrigation === false) {
                continue;
            }

            $delayCacheKey = "sitani_rain_delay_{$device->id}_{$schedule->id}";
            $pendingDelay = Cache::get($delayCacheKey);
            $isDueDelayed = is_array($pendingDelay) && (($pendingDelay['target_at'] ?? '') === $currentDateHm);
            $isDueRegular = substr($schedule->time, 0, 5) === $currentHm;

            if (!$isDueDelayed && !$isDueRegular) {
                continue;
            }

            // Pastikan jadwal hanya diproses maksimal 1x per menit
            $lockKey = "sitani_sched_run_{$device->id}_{$schedule->id}_{$dateHmKey}";
            if (!Cache::add($lockKey, true, 90)) {
                continue;
            }

            // Jika pompa sudah menyala, lewati agar tidak memicu ulang
            if ((int) $device->pump_status === 1 && $device->pump_turn_off_at && now()->lt($device->pump_turn_off_at)) {
                if ($isDueDelayed) {
                    Cache::forget($delayCacheKey);
                }
                continue;
            }

            $threshold = (float) ($device->soil_threshold ?? 45);
            $latestReading = $this->getRecentSoilReading($device);
            $origHm = $isDueDelayed ? ($pendingDelay['sched_hm'] ?? $currentHm) : $currentHm;
            $triggerLabel = $isDueDelayed ? "Tunda Hujan ({$origHm} WIB)" : "Jadwal {$currentHm} WIB";

            // Lapis Utama (Ground Truth): Cek kelembapan tanah fisik Soil 7-in-1
            if ($latestReading && $latestReading->moisture >= $threshold) {
                if ($isDueDelayed) {
                    Cache::forget($delayCacheKey);
                }
                $moistStr = number_format((float) $latestReading->moisture, 1);
                $prefix = $isDueDelayed ? 'Dilewati setelah tunda' : 'Dilewati';
                $this->logSkipped($device, "{$prefix}: Tanah Basah ({$moistStr}% >= {$threshold}%)", 'Sensor Tanah', $triggerLabel);
                continue;
            }

            // Pada jadwal reguler, jika tanah masih kering, cek API cuaca dulu untuk Smart Rain Delay 30 menit
            if ($isDueRegular && !$isDueDelayed) {
                $weatherStatus ??= $this->checkOnlineRainStatus();
                if ($weatherStatus['is_raining']) {
                    $retryAt = $nowWib->copy()->addMinutes(self::RAIN_DELAY_MINUTES);
                    Cache::put($delayCacheKey, [
                        'target_at' => $retryAt->format('Y-m-d H:i'),
                        'sched_hm' => $currentHm,
                    ], (self::RAIN_DELAY_MINUTES + 10) * 60);

                    $this->logSkipped(
                        $device,
                        'Ditunda ' . self::RAIN_DELAY_MINUTES . " mnt (Cek ulang {$retryAt->format('H:i')} WIB)",
                        'Cuaca Online (Tunda)',
                        "Jadwal {$currentHm} WIB"
                    );
                    continue;
                }
            }

            if ($isDueDelayed) {
                Cache::forget($delayCacheKey);
            }

            // Jika perangkat offline, serahkan eksekusi ke RTC DS3231 lokal di ESP32
            if (!$device->isOnline()) {
                $this->logSkipped($device, 'Menunggu RTC Lokal (Offline)', 'Jadwal Server', $triggerLabel);
                continue;
            }

            $durationMin = max(1, (int) ($schedule->duration_minutes ?? 15));
            $this->activatePump($device, $durationMin, $origHm, $isDueDelayed);
        }

        return 0;
    }

    private function getRecentSoilReading(Device $device): ?SensorReading
    {
        return SensorReading::where('device_id', $device->id)
            ->where('created_at', '>=', now()->subMinutes(30))
            ->latest('created_at')
            ->first();
    }

    /** Periksa apakah wilayah kebun (Air Naningan) sedang hujan via Open-Meteo API. */
    private function checkOnlineRainStatus(): array
    {
        return Cache::remember('sitani_open_meteo_rain_now', 180, function () {
            try {
                $response = Http::timeout(5)->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude' => -5.35,
                    'longitude' => 104.65,
                    'current' => 'rain,precipitation,weather_code',
                    'timezone' => 'Asia/Jakarta',
                ]);

                if (!$response->successful()) {
                    return ['is_raining' => false, 'reason' => 'weather_unavailable'];
                }

                $current = $response->json('current', []);
                $rain = (float) ($current['rain'] ?? 0);
                $precip = (float) ($current['precipitation'] ?? 0);
                $code = (int) ($current['weather_code'] ?? 0);

                // WMO codes >= 51 menandakan gerimis / hujan / badai petir
                if ($rain > 0.1 || $precip > 0.1 || ($code >= 51 && $code <= 99)) {
                    return [
                        'is_raining' => true,
                        'reason' => "rain={$rain}mm, code={$code}",
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('Open-Meteo rain check failed: ' . $e->getMessage());
            }

            return ['is_raining' => false, 'reason' => 'clear'];
        });
    }

    private function logSkipped(Device $device, string $durationLabel, string $source, string $triggeredBy): void
    {
        ValveLog::create([
            'device_id' => $device->id,
            'device_code' => $device->device_code,
            'status' => 'OFF',
            'duration' => $durationLabel,
            'source' => $source,
            'triggered_by' => $triggeredBy,
            'started_at' => now(),
            'stopped_at' => now(),
        ]);
    }

    private function activatePump(Device $device, int $durationMinutes, string $timeLabel, bool $wasDelayed = false): void
    {
        $sourceLabel = $wasDelayed ? 'Jadwal (Pasca-Tunda Hujan)' : 'Jadwal Otomatis';
        $triggerLabel = $wasDelayed ? "Tunda {$timeLabel} WIB" : "Timer {$timeLabel} WIB";

        $device->update([
            'pump_status' => 1,
            'pump_duration' => $durationMinutes,
            'pump_turn_off_at' => now()->addMinutes($durationMinutes),
        ]);

        ValveLog::create([
            'device_id' => $device->id,
            'device_code' => $device->device_code,
            'status' => 'ON',
            'duration' => "{$durationMinutes} menit",
            'source' => $sourceLabel,
            'triggered_by' => $triggerLabel,
            'started_at' => now(),
        ]);

        try {
            $mqttHost = env('MQTT_HOST', '127.0.0.1');
            $mqttPort = (int) env('MQTT_PORT', 1883);
            $mqtt = new MqttClient($mqttHost, $mqttPort, 'sitani_sched_exec_' . uniqid());
            $settings = (new ConnectionSettings)->setKeepAliveInterval(10);
            $mqtt->connect($settings, true);

            $payload = json_encode([
                'device_id' => $device->device_code,
                'command' => 'ON',
                'duration' => $durationMinutes * 60,
                'user' => $triggerLabel,
                'timestamp' => now()->toISOString(),
            ]);

            $mqtt->publish('sitani/kebun1/pump/command', $payload, 0);
            $mqtt->disconnect();
        } catch (\Throwable $e) {
            Log::warning("Gagal publish jadwal pompa MQTT: " . $e->getMessage());
        }
    }
}
