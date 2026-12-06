<?php

namespace App\Services;

use App\Models\Device;
use App\Models\PowerReading;
use Carbon\Carbon;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PltsCloudService
{
    private const DEFAULT_URLS = [
        'deye_cloud' => 'https://eu1-developer.deyecloud.com',
        'solarman' => 'https://globalapi.solarmanpv.com',
    ];

    /**
     * Tarik data PLTS & baterai terbaru dari Deye Cloud atau Solarman OpenAPI
     * dan simpan ke tabel power_readings.
     *
     * @return array{ok: bool, message: string, reading: ?PowerReading}
     */
    public function syncDevice(Device $device, bool $forceTokenRefresh = false): array
    {
        $cfg = $this->resolveConfig($device);
        if (! $cfg['configured']) {
            return [
                'ok' => false,
                'message' => 'Kredensial Deye Cloud / Solarman OpenAPI belum dilengkapi.',
                'reading' => null,
            ];
        }

        try {
            $token = $this->getAccessToken($device, $cfg, $forceTokenRefresh);
            $telemetry = $this->fetchTelemetryWithRetry($device, $cfg, $token);

            if (! $telemetry['ok']) {
                $device->update([
                    'plts_last_sync_at' => now(),
                    'plts_last_error' => Str::limit($telemetry['message'], 480),
                ]);

                return [
                    'ok' => false,
                    'message' => $telemetry['message'],
                    'reading' => null,
                ];
            }

            $reading = $this->storeTelemetry($device, $cfg, $telemetry['payload']);

            $device->update([
                'plts_last_sync_at' => now(),
                'plts_last_error' => null,
            ]);

            return [
                'ok' => true,
                'message' => 'Sinkronisasi data inverter PLTS berhasil.',
                'reading' => $reading,
            ];
        } catch (\Throwable $e) {
            Log::warning('PLTS sync exception', [
                'device' => $device->device_code,
                'error' => $e->getMessage(),
            ]);

            $device->update([
                'plts_last_sync_at' => now(),
                'plts_last_error' => Str::limit($e->getMessage(), 480),
            ]);

            return [
                'ok' => false,
                'message' => $e->getMessage(),
                'reading' => null,
            ];
        }
    }

    /**
     * Resolve active provider credentials (Device DB takes precedence over .env).
     */
    public function resolveConfig(Device $device): array
    {
        $env = config('services.plts', []);

        $provider = $device->plts_provider ?: ($env['provider'] ?? 'deye_cloud');
        if (! in_array($provider, ['deye_cloud', 'solarman'], true)) {
            $provider = 'deye_cloud';
        }

        $baseUrl = rtrim((string) ($device->plts_api_base_url ?: ($env['base_url'] ?? '')), '/');
        if ($baseUrl === '') {
            $baseUrl = self::DEFAULT_URLS[$provider];
        }

        $appId = trim((string) ($device->plts_app_id ?: ($env['app_id'] ?? '')));
        $appSecret = trim((string) $device->getDecryptedPltsSecret('plts_app_secret', $env['app_secret'] ?? ''));
        $email = trim((string) ($device->plts_account_email ?: ($env['email'] ?? '')));
        $password = (string) $device->getDecryptedPltsSecret('plts_account_password', $env['password'] ?? '');
        $inverterSn = trim((string) ($device->plts_inverter_sn ?: ($env['inverter_sn'] ?? '2605282430')));
        $loggerSn = trim((string) ($device->plts_logger_sn ?: ($env['logger_sn'] ?? '1245104467')));
        $stationId = trim((string) ($device->plts_station_id ?: ($env['station_id'] ?? '')));

        $enabled = $device->plts_enabled || ! empty($env['app_id']);
        $configured = $enabled && $appId !== '' && $appSecret !== '' && $email !== '' && $password !== '';

        return compact(
            'provider',
            'baseUrl',
            'appId',
            'appSecret',
            'email',
            'password',
            'inverterSn',
            'loggerSn',
            'stationId',
            'configured'
        );
    }

    private function getAccessToken(Device $device, array $cfg, bool $forceRefresh): string
    {
        if (! $forceRefresh && $device->plts_token_expires_at && $device->plts_token_expires_at->isFuture()) {
            $cached = $device->getDecryptedPltsSecret('plts_access_token');
            if ($cached) {
                return $cached;
            }
        }

        $passwordHash = preg_match('/^[a-f0-9]{64}$/', $cfg['password'])
            ? $cfg['password']
            : strtolower(hash('sha256', $cfg['password']));

        if ($cfg['provider'] === 'solarman') {
            $url = "{$cfg['baseUrl']}/account/v1.0/token?appId=" . urlencode($cfg['appId']) . '&language=en';
            $payload = [
                'appSecret' => $cfg['appSecret'],
                'email' => $cfg['email'],
                'password' => $passwordHash,
            ];
        } else {
            $url = "{$cfg['baseUrl']}/v1.0/account/token?appId=" . urlencode($cfg['appId']);
            $identityKey = str_contains($cfg['email'], '@') ? 'email' : 'username';
            $payload = [
                'appSecret' => $cfg['appSecret'],
                $identityKey => $cfg['email'],
                'password' => $passwordHash,
            ];
        }

        $response = Http::timeout(15)->acceptJson()->post($url, $payload);
        $json = $response->json() ?? [];

        if (! $response->successful() || ! $this->apiSucceeded($json)) {
            $msg = $json['msg'] ?? $json['message'] ?? ('HTTP ' . $response->status());
            throw new \RuntimeException("Autentikasi {$cfg['provider']} gagal: {$msg}");
        }

        $token = $json['accessToken'] ?? $json['access_token'] ?? ($json['data']['accessToken'] ?? null);
        if (! $token) {
            throw new \RuntimeException('Token akses tidak ditemukan pada respons API.');
        }

        $expiresIn = (int) ($json['expiresIn'] ?? $json['expires_in'] ?? 86400 * 14);
        $safeTtl = max(300, min($expiresIn - 300, 86400 * 30));

        $device->setEncryptedPltsSecret('plts_access_token', $token);
        $device->plts_token_expires_at = now()->addSeconds($safeTtl);
        $device->save();

        return $token;
    }

    private function fetchTelemetryWithRetry(Device $device, array $cfg, string $token): array
    {
        $result = $cfg['provider'] === 'solarman'
            ? $this->fetchSolarmanTelemetry($device, $cfg, $token)
            : $this->fetchDeyeTelemetry($device, $cfg, $token);

        if (! $result['ok'] && ($result['auth_expired'] ?? false)) {
            $freshToken = $this->getAccessToken($device, $cfg, true);

            return $cfg['provider'] === 'solarman'
                ? $this->fetchSolarmanTelemetry($device, $cfg, $freshToken)
                : $this->fetchDeyeTelemetry($device, $cfg, $freshToken);
        }

        return $result;
    }

    private function fetchDeyeTelemetry(Device $device, array $cfg, string $token): array
    {
        $headers = ['Authorization' => "Bearer {$token}"];
        $candidates = array_values(array_unique(array_filter([
            $cfg['inverterSn'],
            $cfg['loggerSn'],
        ])));

        if (! empty($candidates)) {
            $res = Http::timeout(15)->acceptJson()->withHeaders($headers)
                ->post("{$cfg['baseUrl']}/v1.0/device/latest", ['deviceList' => $candidates]);

            if ($this->isTokenErrorResponse($res)) {
                return ['ok' => false, 'auth_expired' => true, 'message' => 'Token expired'];
            }

            $json = $res->json() ?? [];
            if ($res->successful() && $this->apiSucceeded($json) && ! empty($json['deviceDataList'])) {
                foreach ($json['deviceDataList'] as $item) {
                    if (! empty($item['dataList'])) {
                        return [
                            'ok' => true,
                            'payload' => [
                                'source' => 'device_latest',
                                'deviceSn' => $item['deviceSn'] ?? ($candidates[0] ?? null),
                                'deviceState' => $item['deviceState'] ?? null,
                                'collectionTime' => $item['collectionTime'] ?? null,
                                'dataList' => $item['dataList'],
                            ],
                        ];
                    }
                }
            }
        }

        // Fallback: cari via station/list -> station/latest atau station/device
        $stationId = $cfg['stationId'];
        if ($stationId === '') {
            $listRes = Http::timeout(15)->acceptJson()->withHeaders($headers)
                ->post("{$cfg['baseUrl']}/v1.0/station/list", ['page' => 1, 'size' => 20]);

            if ($this->isTokenErrorResponse($listRes)) {
                return ['ok' => false, 'auth_expired' => true, 'message' => 'Token expired'];
            }

            $listJson = $listRes->json() ?? [];
            $stations = $listJson['stationList'] ?? [];
            if (! empty($stations[0]['id'])) {
                $stationId = (string) $stations[0]['id'];
                $device->update(['plts_station_id' => $stationId]);
            }
        }

        if ($stationId !== '') {
            $stRes = Http::timeout(15)->acceptJson()->withHeaders($headers)
                ->post("{$cfg['baseUrl']}/v1.0/station/latest", ['stationId' => (int) $stationId]);
            $stJson = $stRes->json() ?? [];
            if ($stRes->successful() && $this->apiSucceeded($stJson) && ! empty($stJson)) {
                return [
                    'ok' => true,
                    'payload' => [
                        'source' => 'station_latest',
                        'deviceSn' => $cfg['inverterSn'] ?: $cfg['loggerSn'],
                        'collectionTime' => $stJson['lastUpdateTime'] ?? null,
                        'stationData' => $stJson,
                        'dataList' => [],
                    ],
                ];
            }
        }

        return [
            'ok' => false,
            'message' => 'Data device/station tidak ditemukan di Deye Cloud. Pastikan SN Inverter (' . ($cfg['inverterSn'] ?: '-') . ') & Region API sesuai.',
        ];
    }

    private function fetchSolarmanTelemetry(Device $device, array $cfg, string $token): array
    {
        $headers = ['Authorization' => "bearer {$token}"];
        $query = '?appId=' . urlencode($cfg['appId']) . '&language=en';
        $candidates = array_values(array_unique(array_filter([
            $cfg['inverterSn'],
            $cfg['loggerSn'],
        ])));

        foreach ($candidates as $sn) {
            $res = Http::timeout(15)->acceptJson()->withHeaders($headers)
                ->post("{$cfg['baseUrl']}/device/v1.0/currentData{$query}", ['deviceSn' => $sn]);

            if ($this->isTokenErrorResponse($res)) {
                return ['ok' => false, 'auth_expired' => true, 'message' => 'Token expired'];
            }

            $json = $res->json() ?? [];
            if ($res->successful() && $this->apiSucceeded($json) && ! empty($json['dataList'])) {
                return [
                    'ok' => true,
                    'payload' => [
                        'source' => 'solarman_current',
                        'deviceSn' => $json['deviceSn'] ?? $sn,
                        'deviceState' => $json['deviceState'] ?? null,
                        'collectionTime' => $json['collectionTime'] ?? null,
                        'dataList' => $json['dataList'],
                    ],
                ];
            }
        }

        return [
            'ok' => false,
            'message' => 'Data inverter tidak ditemukan di Solarman API. Periksa SN Inverter / Logger SN.',
        ];
    }

    private function storeTelemetry(Device $device, array $cfg, array $payload): PowerReading
    {
        $metrics = $this->extractNormalizedMetrics($payload);
        $collectedAt = $this->parseCollectionTime($payload['collectionTime'] ?? null);

        $latest = PowerReading::where('device_id', $device->id)->latest('id')->first();
        if (
            $latest
            && $collectedAt
            && $latest->source_collected_at
            && $latest->source_collected_at->equalTo($collectedAt)
        ) {
            return $latest;
        }

        return PowerReading::create([
            'device_id' => $device->id,
            'provider' => $cfg['provider'],
            'inverter_sn' => $payload['deviceSn'] ?? $cfg['inverterSn'],
            'battery_soc' => $metrics['battery_soc'],
            'battery_voltage' => $metrics['battery_voltage'],
            'battery_current' => $metrics['battery_current'],
            'battery_power' => $metrics['battery_power'],
            'battery_charge_power' => $metrics['battery_charge_power'],
            'battery_discharge_power' => $metrics['battery_discharge_power'],
            'battery_status' => $metrics['battery_status'],
            'pv_power' => $metrics['pv_power'],
            'load_power' => $metrics['load_power'],
            'grid_power' => $metrics['grid_power'],
            'daily_pv_kwh' => $metrics['daily_pv_kwh'],
            'daily_charge_kwh' => $metrics['daily_charge_kwh'],
            'daily_discharge_kwh' => $metrics['daily_discharge_kwh'],
            'daily_load_kwh' => $metrics['daily_load_kwh'],
            'device_state' => $this->normalizeDeviceState($payload['deviceState'] ?? null),
            'source_collected_at' => $collectedAt,
            'raw_payload' => $payload,
        ]);
    }

    private function extractNormalizedMetrics(array $payload): array
    {
        $map = [];

        foreach (($payload['dataList'] ?? []) as $entry) {
            $rawKey = $entry['key'] ?? $entry['name'] ?? null;
            if (! $rawKey || ! array_key_exists('value', $entry) || $entry['value'] === '' || $entry['value'] === null) {
                continue;
            }

            $val = is_numeric($entry['value']) ? (float) $entry['value'] : $entry['value'];
            $unit = strtolower(trim((string) ($entry['unit'] ?? '')));

            if (is_float($val)) {
                if ($unit === 'kw') {
                    $val *= 1000.0;
                } elseif ($unit === 'wh') {
                    $val /= 1000.0;
                }
            }

            foreach ([$entry['key'] ?? '', $entry['name'] ?? ''] as $label) {
                $norm = $this->normalizeKey((string) $label);
                if ($norm !== '' && ! array_key_exists($norm, $map)) {
                    $map[$norm] = $val;
                }
            }
        }

        // Also flatten stationData scalars (for station/latest responses)
        foreach (($payload['stationData'] ?? []) as $k => $v) {
            if (is_numeric($v) || is_string($v)) {
                $norm = $this->normalizeKey((string) $k);
                if ($norm !== '' && ! array_key_exists($norm, $map)) {
                    $map[$norm] = is_numeric($v) ? (float) $v : $v;
                }
            }
        }

        $pick = static function (array $keys) use ($map): ?float {
            foreach ($keys as $key) {
                if (isset($map[$key]) && is_numeric($map[$key])) {
                    return (float) $map[$key];
                }
            }

            return null;
        };

        $soc = $pick(['soc', 'batterysoc', 'bmssoc', 'batterycapacity']);
        if ($soc !== null) {
            $soc = max(0.0, min(100.0, $soc));
        }

        $battVoltage = $pick(['batteryvoltage', 'bmsvoltage', 'vbat', 'dcvoltagebattery']);
        $battCurrent = $pick(['batterycurrent', 'bmscurrent', 'ibat']);
        $battPower = $pick(['batterypower', 'bmspower', 'totalbatterypower']);
        $chargePower = $pick(['batterycharge', 'batterychargepower', 'chargepower', 'bmschargepower', 'chargingpower']);
        $dischargePower = $pick(['batterydischarge', 'batterydischargepower', 'dischargepower', 'bmsdischargepower', 'dischargingpower']);

        $pvPower = $pick(['totalsolarpower', 'solarpower', 'pvpower', 'generationpower', 'totaldcpower', 'dcpower']);
        if ($pvPower === null) {
            $pvSum = 0.0;
            $pvFound = false;
            foreach (['pv1power', 'pv2power', 'pv3power', 'pv4power', 'dc1power', 'dc2power'] as $pvKey) {
                if (isset($map[$pvKey]) && is_numeric($map[$pvKey])) {
                    $pvSum += max(0.0, (float) $map[$pvKey]);
                    $pvFound = true;
                }
            }
            if ($pvFound) {
                $pvPower = $pvSum;
            }
        }

        $loadPower = $pick(['totalloadpower', 'loadpower', 'usepower', 'consumptionpower', 'totalconsumptionpower', 'upspower', 'backuploadpower', 'loadtotalpower']);
        $gridPower = $pick(['totalgridpower', 'gridpower', 'wirepower', 'acpower']);

        // Normalize charge/discharge power from signed batteryPower or voltage*current when explicit keys are absent
        if ($chargePower === null && $dischargePower === null && $battPower !== null) {
            $chargeStateText = strtolower((string) ($map['batterystatus'] ?? $map['chargestatus'] ?? ''));
            if (str_contains($chargeStateText, 'discharg')) {
                $chargePower = 0.0;
                $dischargePower = abs($battPower);
            } elseif (str_contains($chargeStateText, 'charg')) {
                $chargePower = abs($battPower);
                $dischargePower = 0.0;
            } elseif ($battPower < 0) {
                // Deye station/latest & device/latest: negative often indicates discharge or charge; cross-check PV vs Load if large margin
                if ($pvPower !== null && $loadPower !== null && ($pvPower - $loadPower) > 50) {
                    $chargePower = abs($battPower);
                    $dischargePower = 0.0;
                } else {
                    $chargePower = 0.0;
                    $dischargePower = abs($battPower);
                }
            } elseif ($battPower > 0) {
                if ($pvPower !== null && $loadPower !== null && ($loadPower - $pvPower) > 50) {
                    $chargePower = 0.0;
                    $dischargePower = abs($battPower);
                } else {
                    $chargePower = abs($battPower);
                    $dischargePower = 0.0;
                }
            } else {
                $chargePower = 0.0;
                $dischargePower = 0.0;
            }
        }

        $batteryStatus = 'Standby';
        if (($chargePower ?? 0) > 15) {
            $batteryStatus = 'Charging';
        } elseif (($dischargePower ?? 0) > 15) {
            $batteryStatus = 'Discharging';
        }

        return [
            'battery_soc' => $soc !== null ? round($soc, 2) : null,
            'battery_voltage' => $battVoltage !== null ? round($battVoltage, 2) : null,
            'battery_current' => $battCurrent !== null ? round($battCurrent, 2) : null,
            'battery_power' => $battPower !== null ? round($battPower, 2) : null,
            'battery_charge_power' => $chargePower !== null ? round($chargePower, 2) : null,
            'battery_discharge_power' => $dischargePower !== null ? round($dischargePower, 2) : null,
            'battery_status' => $batteryStatus,
            'pv_power' => $pvPower !== null ? round(max(0.0, $pvPower), 2) : null,
            'load_power' => $loadPower !== null ? round(max(0.0, $loadPower), 2) : null,
            'grid_power' => $gridPower !== null ? round($gridPower, 2) : null,
            'daily_pv_kwh' => $pick(['dailyactiveproduction', 'dayenergy', 'dailypvgeneration', 'generationvalue']),
            'daily_charge_kwh' => $pick(['dailychargeenergy', 'chargeenergy', 'dailybatterychargeenergy']),
            'daily_discharge_kwh' => $pick(['dailydischargeenergy', 'dischargeenergy', 'dailybatterydischargeenergy']),
            'daily_load_kwh' => $pick(['dailyconsumption', 'useenergy', 'dailyloadconsumption', 'dailyuseenergy']),
        ];
    }

    private function normalizeKey(string $raw): string
    {
        return strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $raw) ?? '');
    }

    private function parseCollectionTime(mixed $value): ?Carbon
    {
        if (! is_numeric($value)) {
            return null;
        }

        $ts = (int) $value;
        if ($ts <= 0) {
            return null;
        }

        if ($ts > 9999999999) {
            $ts = (int) floor($ts / 1000);
        }

        return Carbon::createFromTimestamp($ts);
    }

    private function normalizeDeviceState(mixed $state): ?string
    {
        if ($state === null) {
            return null;
        }

        return match ((string) $state) {
            '1', 'ONLINE', 'Normal', 'normal' => 'Online',
            '2', 'ALERT', 'Alert' => 'Peringatan',
            '3', 'OFFLINE', 'Offline' => 'Offline',
            default => (string) $state,
        };
    }

    private function apiSucceeded(array $json): bool
    {
        if (isset($json['success'])) {
            return (bool) $json['success'];
        }

        $code = (string) ($json['code'] ?? '');

        return $code === '' || $code === '0' || $code === '1000000';
    }

    private function isTokenErrorResponse(Response $res): bool
    {
        if ($res->status() === 401) {
            return true;
        }

        $json = $res->json() ?? [];
        $code = (string) ($json['code'] ?? '');
        $msg = strtolower((string) ($json['msg'] ?? $json['message'] ?? ''));

        return in_array($code, ['1000012', '2101014', '2101015'], true)
            || str_contains($msg, 'token');
    }
}
