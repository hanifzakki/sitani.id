<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Api\FirmwareController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\SensorController;

// 1. Halaman Utama / Form Login (GET)
Route::get('/', function () {
    return view('auth.login');
})->name('login');

// 2. Memproses data login dari form (POST)
Route::post('/login', [SensorController::class, 'processLogin']);

// 3. Route Logout
Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout');

// 4. Route Khusus Petani & Mitra (Wajib Login)
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('petani.dashboard');
    Route::get('/mitra/dashboard', [DashboardController::class, 'mitraIndex'])->name('mitra.dashboard');
    Route::get('/dashboard/export-csv', [SensorController::class, 'exportCsv'])->name('petani.exportCsv');
    Route::post('/dashboard/schedules', [AdminController::class, 'storeSchedule'])->name('petani.schedules.store');
    Route::post('/dashboard/schedules/{id}/toggle', [AdminController::class, 'toggleSchedule'])->name('petani.schedules.toggle');
    Route::delete('/dashboard/schedules/{id}', [AdminController::class, 'deleteSchedule'])->name('petani.schedules.destroy');
});

// 5. Route Khusus Admin (Wajib Login & Hak Akses Admin)
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');

    // Pengaturan Perangkat (Simpan WiFi, MQTT, Interval, Ambang Batas, Command, PLTS)
    Route::post('/admin/devices/{id}/config', [AdminController::class, 'updateDeviceConfig'])->name('admin.devices.config');
    Route::post('/admin/devices/{id}/plts', [AdminController::class, 'updatePltsConfig'])->name('admin.devices.plts');
    Route::post('/admin/devices/{id}/command', [AdminController::class, 'sendDeviceCommand'])->name('admin.devices.command');
    Route::post('/admin/devices', [AdminController::class, 'storeDevice'])->name('admin.devices.store');
    Route::delete('/admin/devices/{id}', [AdminController::class, 'deleteDevice'])->name('admin.devices.destroy');

    // Unduh Data Sensor CSV
    Route::get('/admin/export-csv', [SensorController::class, 'exportCsv'])->name('admin.exportCsv');

    // Manajemen Jadwal Penyiraman Otomatis
    Route::post('/admin/schedules', [AdminController::class, 'storeSchedule'])->name('admin.schedules.store');
    Route::post('/admin/schedules/{id}/toggle', [AdminController::class, 'toggleSchedule'])->name('admin.schedules.toggle');
    Route::delete('/admin/schedules/{id}', [AdminController::class, 'deleteSchedule'])->name('admin.schedules.destroy');

    // Manajemen Firmware (OTA)
    Route::get('/admin/firmware', function () {
        return redirect()->to(route('admin.dashboard') . '?tab=pengaturan#firmware-section');
    })->name('firmware.index');

    Route::post('/admin/firmware/upload', [FirmwareController::class, 'store'])->name('firmware.store');
    Route::post('/admin/firmware/{id}/active', [FirmwareController::class, 'setActive'])->name('firmware.setActive');
    Route::get('/admin/firmware/{id}/download', [FirmwareController::class, 'download'])->name('firmware.download');
    Route::delete('/admin/firmware/{id}', [FirmwareController::class, 'destroy'])->name('firmware.destroy');
});
