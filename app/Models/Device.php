<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_code',
        'name',
        'location',
        'interval_sec',
        'soil_threshold',
        'soil_target',
        'ph_min',
        'ph_max',
        'temp_max',
        'ec_min',
        'ec_max',
        'nitrogen_target',
        'phosphorus_target',
        'potassium_target',
        'auto_irrigation',
        'irrigation_duration',
        'wifi_ssid',
        'wifi_password',
        'wifi_backup_ssid',
        'wifi_backup_password',
        'wifi_mode',
        'wifi_rssi',
        'ip_address',
        'mac_address',
        'mqtt_server',
        'mqtt_port',
        'mqtt_user',
        'mqtt_pass',
        'firmware_version',
        'pending_command',
        'pump_status',
        'pump_duration',
        'network_status_at',
        'pump_turn_off_at',
        'status',
        'last_seen',
        'plts_provider',
        'plts_api_base_url',
        'plts_app_id',
        'plts_app_secret',
        'plts_account_email',
        'plts_account_password',
        'plts_inverter_sn',
        'plts_logger_sn',
        'plts_station_id',
        'plts_enabled',
        'plts_access_token',
        'plts_token_expires_at',
        'plts_last_sync_at',
        'plts_last_error',
    ];

    protected $casts = [
        'auto_irrigation' => 'boolean',
        'plts_enabled' => 'boolean',
        'last_seen' => 'datetime',
        'network_status_at' => 'datetime',
        'pump_turn_off_at' => 'datetime',
        'plts_token_expires_at' => 'datetime',
        'plts_last_sync_at' => 'datetime',
    ];

    public function isOnline(): bool
    {
        if (!$this->last_seen) {
            return false;
        }

        // ESP32 mengirim heartbeat /status setiap 30 detik.
        // Jika dalam 75 detik tidak ada kabar, anggap ESP32 offline/mati.
        $freshnessWindow = 75;
        $now = now();

        return $this->last_seen->greaterThanOrEqualTo($now->copy()->subSeconds($freshnessWindow))
            && $this->last_seen->lessThanOrEqualTo($now);
    }

    public function hasFreshNetworkStatus(): bool
    {
        if (! $this->isOnline() || ! $this->network_status_at) {
            return false;
        }

        $freshnessWindow = max(120, ((int) ($this->interval_sec ?? 30) * 3));
        $now = now();

        return $this->network_status_at->greaterThanOrEqualTo($now->copy()->subSeconds($freshnessWindow))
            && $this->network_status_at->lessThanOrEqualTo($now);
    }

    public function readings()
    {
        return $this->hasMany(SensorReading::class);
    }

    public function valveLogs()
    {
        return $this->hasMany(ValveLog::class);
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }

    public function powerReadings()
    {
        return $this->hasMany(PowerReading::class);
    }

    public function latestPowerReading()
    {
        return $this->hasOne(PowerReading::class)->latestOfMany();
    }

    public function getDecryptedPltsSecret(string $field, ?string $fallback = null): ?string
    {
        $raw = $this->{$field} ?? null;
        if (! $raw) {
            return $fallback ?: null;
        }

        try {
            return Crypt::decryptString($raw);
        } catch (\Throwable) {
            return $raw;
        }
    }

    public function setEncryptedPltsSecret(string $field, ?string $plain): void
    {
        if ($plain === null || $plain === '') {
            return;
        }

        $this->{$field} = Crypt::encryptString($plain);
    }

    public function hasPltsConfigured(): bool
    {
        $env = config('services.plts', []);
        $enabled = $this->plts_enabled || ! empty($env['app_id']);
        if (! $enabled) {
            return false;
        }

        $appId = $this->plts_app_id ?: ($env['app_id'] ?? null);
        $appSecret = $this->getDecryptedPltsSecret('plts_app_secret', $env['app_secret'] ?? null);
        $email = $this->plts_account_email ?: ($env['email'] ?? null);
        $password = $this->getDecryptedPltsSecret('plts_account_password', $env['password'] ?? null);

        return ! empty($appId) && ! empty($appSecret) && ! empty($email) && ! empty($password);
    }
}
