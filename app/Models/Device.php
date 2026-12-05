<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
    ];

    protected $casts = [
        'auto_irrigation' => 'boolean',
        'last_seen' => 'datetime',
        'network_status_at' => 'datetime',
        'pump_turn_off_at' => 'datetime',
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
}
