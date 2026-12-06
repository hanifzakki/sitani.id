<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SensorController;
use App\Http\Controllers\Api\FirmwareController;

Route::post('/sensor/store', [SensorController::class, 'store']);
Route::get('/sensor/latest', [SensorController::class, 'getLatest']);
Route::get('/sensor/history', [SensorController::class, 'getHistory']);
Route::get('/power/history', [SensorController::class, 'getPowerHistory']);
Route::get('/sensor/export-csv', [SensorController::class, 'exportCsv']);

// Endpoint untuk ESP32 mengecek status pompa
Route::get('/device/{code}/pump-status', [SensorController::class, 'getPumpStatus']);

// Endpoint dari Dashboard Web untuk mengubah status pompa & log katup
Route::post('/device/pump-control', [SensorController::class, 'updatePumpStatus']);
Route::get('/device/{code}/valve-logs', [SensorController::class, 'getValveLogs']);

// Endpoint untuk ESP32 membaca konfigurasi (WiFi, MQTT, ambang batas, pending command, OTA)
Route::get('/device/{code}/config', [SensorController::class, 'getDeviceConfig']);

// Endpoint untuk ESP32 mengirim heartbeat status (RSSI WiFi, IP, MAC, versi firmware)
Route::post('/device/{code}/status', [SensorController::class, 'updateDeviceStatus']);

Route::get('/firmware/check', [FirmwareController::class, 'checkUpdate']);
