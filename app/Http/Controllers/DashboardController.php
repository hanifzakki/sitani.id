<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\PowerReading;
use App\Models\Schedule;
use App\Models\SensorReading;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class DashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $role = auth()->user()?->role;
        if ($role === 'admin') {
            return redirect()->route('admin.dashboard');
        }
        if ($role === 'mitra') {
            return redirect()->route('mitra.dashboard');
        }

        $device = Device::query()->orderByDesc('last_seen')->first() 
            ?? Device::query()->where('device_code', 'SITANI-01')->first();
        $latestReading = $device
            ? SensorReading::query()->where('device_id', $device->id)->latest()->first()
            : null;
        $latestPower = $device
            ? PowerReading::query()->where('device_id', $device->id)->latest('id')->first()
            : null;
        $schedules = $device
            ? Schedule::query()->where('device_id', $device->id)->orderBy('time')->get()
            : collect();
        $deviceCode = $device?->device_code ?? 'SITANI-01';

        return view('user.dashboard', compact('device', 'deviceCode', 'latestReading', 'latestPower', 'schedules'));
    }

    public function mitraIndex(): View|RedirectResponse
    {
        $device = Device::query()->orderByDesc('last_seen')->first() 
            ?? Device::query()->where('device_code', 'SITANI-01')->first();
        $latestReading = $device
            ? SensorReading::query()->where('device_id', $device->id)->latest()->first()
            : null;
        $latestPower = $device
            ? PowerReading::query()->where('device_id', $device->id)->latest('id')->first()
            : null;
        $deviceCode = $device?->device_code ?? 'SITANI-01';

        return view('mitra.dashboard', compact('device', 'deviceCode', 'latestReading', 'latestPower'));
    }
}
