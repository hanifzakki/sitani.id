<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PowerReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'provider',
        'inverter_sn',
        'battery_soc',
        'battery_voltage',
        'battery_current',
        'battery_power',
        'battery_charge_power',
        'battery_discharge_power',
        'battery_status',
        'pv_power',
        'load_power',
        'grid_power',
        'daily_pv_kwh',
        'daily_charge_kwh',
        'daily_discharge_kwh',
        'daily_load_kwh',
        'device_state',
        'source_collected_at',
        'raw_payload',
    ];

    protected $casts = [
        'battery_soc' => 'float',
        'battery_voltage' => 'float',
        'battery_current' => 'float',
        'battery_power' => 'float',
        'battery_charge_power' => 'float',
        'battery_discharge_power' => 'float',
        'pv_power' => 'float',
        'load_power' => 'float',
        'grid_power' => 'float',
        'daily_pv_kwh' => 'float',
        'daily_charge_kwh' => 'float',
        'daily_discharge_kwh' => 'float',
        'daily_load_kwh' => 'float',
        'source_collected_at' => 'datetime',
        'raw_payload' => 'array',
    ];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }
}
