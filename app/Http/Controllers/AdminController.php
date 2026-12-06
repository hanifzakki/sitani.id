<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use App\Models\Device;
use App\Models\Firmware;
use App\Models\PowerReading;
use App\Models\SensorReading;
use App\Models\ValveLog;
use App\Models\Schedule;
use App\Models\User;
use App\Services\PltsCloudService;

class AdminController extends Controller
{
    // Halaman Dashboard Utama Khusus Admin
    public function index(Request $request)
    {
        $devices = Device::all();

        // Pastikan minimal ada 1 perangkat jika database belum terisi
        if ($devices->isEmpty()) {
            Device::create([
                'device_code' => 'SITANI-01',
                'name' => 'ESP32-S3 Node Kebun Kopi',
                'location' => 'Blok A - Kebun Robusta Naningan',
                'wifi_ssid' => 'SITANI_Coffee_Router',
                'wifi_password' => 'airnaningan2026',
                'wifi_backup_ssid' => 'Hotspot_Mandor_Tani',
                'wifi_backup_password' => 'kopi12345',
                'wifi_mode' => 'sta',
                'mqtt_server' => 'mqtt.sitani.id',
                'mqtt_port' => 1883,
                'interval_sec' => 30,
                'soil_threshold' => 45,
                'soil_target' => 75,
                'ph_min' => 5.5,
                'ph_max' => 6.5,
                'temp_max' => 35.0,
                'ec_min' => 300,
                'ec_max' => 1500,
                'nitrogen_target' => 40,
                'phosphorus_target' => 30,
                'potassium_target' => 50,
                'auto_irrigation' => true,
                'irrigation_duration' => 15,
                'firmware_version' => 'v1.0.0',
                'status' => 'offline',
            ]);
            $devices = Device::all();
        }

        // Perangkat yang sedang dipilih di panel pengaturan (default ke yang paling baru aktif)
        $defaultDevice = $devices->sortByDesc('last_seen')->first() ?? $devices->first();
        $selectedCode = $request->query('device_code', $defaultDevice->device_code);
        $selectedDevice = $devices->where('device_code', $selectedCode)->first() ?? $defaultDevice;

        // Daftar firmware dan firmware aktif
        $firmwares = Firmware::orderBy('created_at', 'desc')->get();
        $activeFirmware = Firmware::where('is_active', true)->latest()->first() ?? Firmware::latest()->first();

        // Statistik dashboard
        $totalDevices = $devices->count();
        $onlineDevices = $devices->filter(fn (Device $device) => $device->isOnline())->count();
        $totalUsers = User::count();

        // Data sensor terakhir (Modbus 7-in-1)
        $latestReading = SensorReading::where('device_id', $selectedDevice->id)->latest()->first();

        // Data daya & baterai PLTS terakhir (Deye / Solarman)
        $latestPower = PowerReading::where('device_id', $selectedDevice->id)->latest('id')->first();

        // Riwayat penyiraman real-time
        $valveLogs = ValveLog::where(function ($query) use ($selectedDevice) {
            $query->where('device_id', $selectedDevice->id)
                ->orWhere('device_code', $selectedDevice->device_code);
        })->latest('started_at')->take(10)->get();

        // Jadwal otomatis
        $schedules = Schedule::orderBy('time', 'asc')->get();

        return view('admin.dashboard', compact(
            'totalDevices',
            'onlineDevices',
            'totalUsers',
            'latestReading',
            'latestPower',
            'valveLogs',
            'devices',
            'selectedDevice',
            'firmwares',
            'activeFirmware',
            'schedules'
        ));
    }

    // Update Konfigurasi Perangkat (WiFi, MQTT, Sensor 7-in-1, Otomatisasi)
    public function updateDeviceConfig(Request $request, $id)
    {
        $device = Device::findOrFail($id);

        $validated = $request->validate([
            'name' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:150',
            'wifi_ssid' => 'required|string|max:100',
            'wifi_password' => 'nullable|string|max:100',
            'wifi_backup_ssid' => 'nullable|string|max:100',
            'wifi_backup_password' => 'nullable|string|max:100',
            'wifi_mode' => 'required|in:sta,ap,both',
            'mqtt_server' => 'required|string|max:150',
            'mqtt_port' => 'required|integer|min:1|max:65535',
            'mqtt_user' => 'nullable|string|max:100',
            'mqtt_pass' => 'nullable|string|max:100',
            'interval_sec' => 'required|integer|min:5|max:3600',
            'soil_threshold' => 'required|integer|min:0|max:100',
            'soil_target' => 'required|integer|min:0|max:100',
            'ph_min' => 'nullable|numeric|min:3|max:10',
            'ph_max' => 'nullable|numeric|min:3|max:10',
            'temp_max' => 'nullable|numeric|min:10|max:60',
            'ec_min' => 'nullable|numeric|min:0|max:5000',
            'ec_max' => 'nullable|numeric|min:0|max:5000',
            'nitrogen_target' => 'nullable|numeric|min:0|max:300',
            'phosphorus_target' => 'nullable|numeric|min:0|max:300',
            'potassium_target' => 'nullable|numeric|min:0|max:300',
            'auto_irrigation' => 'nullable|boolean',
            'irrigation_duration' => 'required|integer|min:1|max:120',
        ]);

        $validated['auto_irrigation'] = $request->has('auto_irrigation');

        $device->update($validated);
        self::publishSchedulesToDevice($device);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => "Pengaturan alat & parameter 7-in-1 [{$device->device_code}] berhasil disimpan!",
                'device' => $device
            ]);
        }

        return redirect()->to(route('admin.dashboard') . '?tab=pengaturan&device_code=' . $device->device_code)
            ->with('success', "Pengaturan alat & parameter 7-in-1 [{$device->device_code}] berhasil disimpan!");
    }

    // Kirim Perintah Jarak Jauh ke ESP32 (Reboot, OTA Trigger, Reset, Sinkronisasi)
    public function sendDeviceCommand(Request $request, $id)
    {
        $device = Device::findOrFail($id);

        $request->validate([
            'command' => 'required|in:reboot,ota,reset_defaults,sync',
            'firmware_id' => 'nullable|integer|exists:firmwares,id',
        ]);

        $command = $request->command;
        $message = '';

        if ($command === 'reset_defaults') {
            $device->update([
                'wifi_ssid' => 'SITANI_Coffee_Router',
                'wifi_password' => 'airnaningan2026',
                'wifi_backup_ssid' => null,
                'wifi_backup_password' => null,
                'wifi_mode' => 'sta',
                'mqtt_server' => 'mqtt.sitani.id',
                'mqtt_port' => 1883,
                'interval_sec' => 30,
                'soil_threshold' => 45,
                'soil_target' => 75,
                'ph_min' => 5.5,
                'ph_max' => 6.5,
                'temp_max' => 35.0,
                'ec_min' => 300,
                'ec_max' => 1500,
                'nitrogen_target' => 40,
                'phosphorus_target' => 30,
                'potassium_target' => 50,
                'auto_irrigation' => true,
                'irrigation_duration' => 15,
                'pending_command' => 'reset_defaults'
            ]);
            $message = "Pengaturan alat [{$device->device_code}] berhasil direset ke setelan pabrik.";
        } elseif ($command === 'reboot') {
            $device->update(['pending_command' => 'reboot']);
            $message = "Perintah REBOOT telah dikirim ke perangkat [{$device->device_code}]. Perangkat akan merestart.";
        } elseif ($command === 'ota') {
            if ($request->filled('firmware_id')) {
                $activeFw = Firmware::findOrFail($request->input('firmware_id'));
                Firmware::where('is_active', true)->update(['is_active' => false]);
                $activeFw->update(['is_active' => true]);
            } else {
                $activeFw = Firmware::where('is_active', true)->latest()->first() ?? Firmware::latest()->first();
            }

            if ($activeFw && \Illuminate\Support\Facades\Storage::disk('public')->exists($activeFw->file_path)) {
                $device->update(['pending_command' => 'ota']);
                $published = self::publishOtaCommand($device, $activeFw);

                if ($device->isOnline() && $published) {
                    $device->update(['pending_command' => null]);
                    $message = "Perintah OTA UPDATE versi {$activeFw->version} berhasil dikirim langsung ke ESP32 via MQTT!";
                } elseif (!$device->isOnline()) {
                    $message = "Target firmware versi {$activeFw->version} disimpan sebagai antrean OTA. Karena alat sedang offline, pembaruan akan dikirim otomatis saat ESP32 kembali terhubung.";
                } else {
                    $message = "Antrean OTA versi {$activeFw->version} tersimpan, namun broker MQTT belum merespons.";
                }
            } else {
                $message = "File biner firmware tidak ditemukan di server untuk dipasang ke ESP32.";
            }
        } elseif ($command === 'sync') {
            $device->update(['pending_command' => 'sync', 'last_seen' => now()]);
            self::publishSchedulesToDevice($device);
            $message = "Perintah FORCE SYNC & sinkronisasi jadwal telah dikirim ke perangkat [{$device->device_code}].";
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'command' => $command
            ]);
        }

        return redirect()->to(route('admin.dashboard') . '?tab=pengaturan&device_code=' . $device->device_code)
            ->with('success', $message);
    }

    // Menambah Perangkat Baru
    public function storeDevice(Request $request)
    {
        $request->validate([
            'device_code' => 'required|string|max:50|unique:devices,device_code',
            'name' => 'nullable|string|max:100',
            'location' => 'required|string|max:150',
        ]);

        $device = Device::create([
            'device_code' => strtoupper(trim($request->device_code)),
            'name' => $request->name ?? ('Node ' . strtoupper(trim($request->device_code))),
            'location' => $request->location,
            'wifi_ssid' => 'SITANI_Coffee_Router',
            'wifi_password' => 'airnaningan2026',
            'wifi_mode' => 'sta',
            'mqtt_server' => 'mqtt.sitani.id',
            'mqtt_port' => 1883,
            'interval_sec' => 30,
            'soil_threshold' => 45,
            'soil_target' => 75,
            'ph_min' => 5.5,
            'ph_max' => 6.5,
            'temp_max' => 35.0,
            'ec_min' => 300,
            'ec_max' => 1500,
            'nitrogen_target' => 40,
            'phosphorus_target' => 30,
            'potassium_target' => 50,
            'auto_irrigation' => true,
            'irrigation_duration' => 15,
            'firmware_version' => 'v1.0.0',
            'status' => 'offline',
        ]);

        return redirect()->to(route('admin.dashboard') . '?tab=pengaturan&device_code=' . $device->device_code)
            ->with('success', "Perangkat [{$device->device_code}] berhasil didaftarkan ke sistem!");
    }

    // Hapus Perangkat
    public function deleteDevice($id)
    {
        $device = Device::findOrFail($id);

        if (Device::count() <= 1) {
            return back()->with('error', 'Tidak dapat menghapus satu-satunya perangkat utama!');
        }

        $code = $device->device_code;
        $device->delete();

        return redirect()->to(route('admin.dashboard') . '?tab=pengaturan')
            ->with('success', "Perangkat [{$code}] berhasil dihapus dari sistem.");
    }

    // Tambah Jadwal Penyiraman Baru
    public function storeSchedule(Request $request): RedirectResponse
    {
        $request->validate([
            'time' => 'required',
            'duration_minutes' => 'nullable|integer|min:1|max:180',
            'device_code' => 'sometimes|required|exists:devices,device_code',
        ]);

        $deviceCode = request()->routeIs('petani.schedules.*')
            ? 'SITANI-01'
            : $request->input('device_code');
        $device = $deviceCode
            ? Device::query()->where('device_code', $deviceCode)->firstOrFail()
            : Device::query()->firstOrFail();

        Schedule::create([
            'device_id' => $device->id,
            'time' => $request->time,
            'duration_minutes' => $request->duration_minutes ?? 15,
            'is_active' => true,
        ]);

        self::publishSchedulesToDevice($device);

        return redirect()->to($this->scheduleDashboardUrl())
            ->with('success', "Jadwal penyiraman pukul {$request->time} WIB berhasil ditambahkan!");
    }

    // Toggle Aktif / Nonaktif Jadwal
    public function toggleSchedule(int $id): RedirectResponse
    {
        $schedule = $this->findScheduleForCurrentDashboard($id);
        $schedule->is_active = !$schedule->is_active;
        $schedule->save();

        if ($schedule->device) {
            self::publishSchedulesToDevice($schedule->device);
        }

        return redirect()->to($this->scheduleDashboardUrl())
            ->with('success', "Status jadwal pukul {$schedule->time} WIB diperbarui.");
    }

    // Hapus Jadwal
    public function deleteSchedule(int $id): RedirectResponse
    {
        $schedule = $this->findScheduleForCurrentDashboard($id);
        $device = $schedule->device;
        $time = $schedule->time;
        $schedule->delete();

        if ($device) {
            self::publishSchedulesToDevice($device);
        }

        return redirect()->to($this->scheduleDashboardUrl())
            ->with('success', "Jadwal pukul {$time} WIB berhasil dihapus.");
    }

    /** Publish instruksi OTA firmware via MQTT ke ESP32. */
    public static function publishOtaCommand(Device $device, Firmware $firmware): bool
    {
        if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($firmware->file_path)) {
            return false;
        }

        $fullPath = storage_path('app/public/' . $firmware->file_path);
        $sha256 = hash_file('sha256', $fullPath);
        $downloadUrl = asset('storage/' . $firmware->file_path);

        try {
            $mqttHost = env('MQTT_HOST', '127.0.0.1');
            $mqttPort = (int)env('MQTT_PORT', 1883);
            $mqtt = new \PhpMqtt\Client\MqttClient($mqttHost, $mqttPort, 'sitani_ota_' . uniqid());
            $settings = (new \PhpMqtt\Client\ConnectionSettings)->setKeepAliveInterval(10);
            $mqtt->connect($settings, true);

            $otaPayload = json_encode([
                'device_id'    => $device->device_code,
                'command'      => 'OTA_UPDATE',
                'version'      => $firmware->version,
                'url'          => $downloadUrl,
                'firmware_url' => $downloadUrl,
                'sha256'       => $sha256,
                'timestamp'    => now()->toISOString(),
            ]);

            $mqtt->publish('sitani/kebun1/ota/command', $otaPayload, 0);
            $mqtt->disconnect();
            return true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Gagal publish MQTT OTA: " . $e->getMessage());
            return false;
        }
    }

    /** Sinkronkan jadwal & ambang batas kelembapan ke ESP32 agar tetap berjalan saat offline via RTC. */
    public static function publishSchedulesToDevice(Device $device): void
    {
        try {
            $schedules = Schedule::where('device_id', $device->id)
                ->orderBy('time', 'asc')
                ->get()
                ->map(fn ($s) => [
                    'time' => substr($s->time, 0, 5),
                    'duration' => (int) ($s->duration_minutes ?? 15),
                    'active' => (bool) $s->is_active,
                ])
                ->values();

            $payload = json_encode([
                'device_id' => $device->device_code,
                'soil_threshold' => (float) ($device->soil_threshold ?? 45),
                'auto_irrigation' => (bool) ($device->auto_irrigation ?? true),
                'unix_time' => now('Asia/Jakarta')->timestamp,
                'schedules' => $schedules,
            ]);

            $mqttHost = env('MQTT_HOST', '127.0.0.1');
            $mqttPort = (int)env('MQTT_PORT', 1883);
            $mqtt = new \PhpMqtt\Client\MqttClient($mqttHost, $mqttPort, 'sitani_sched_' . uniqid());
            $settings = (new \PhpMqtt\Client\ConnectionSettings)->setKeepAliveInterval(10);
            $mqtt->connect($settings, true);
            $mqtt->publish('sitani/kebun1/schedule', $payload, 0);
            $mqtt->disconnect();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Gagal sync jadwal ke MQTT: " . $e->getMessage());
        }
    }

    // Simpan & Test Koneksi Inverter PLTS (Deye Cloud / Solarman OpenAPI)
    public function updatePltsConfig(Request $request, $id, PltsCloudService $pltsService): RedirectResponse
    {
        $device = Device::findOrFail($id);

        $validated = $request->validate([
            'plts_provider' => 'required|in:deye_cloud,solarman',
            'plts_api_base_url' => 'nullable|url|max:255',
            'plts_app_id' => 'nullable|string|max:120',
            'plts_app_secret' => 'nullable|string|max:255',
            'plts_account_email' => 'nullable|string|max:150',
            'plts_account_password' => 'nullable|string|max:255',
            'plts_inverter_sn' => 'nullable|string|max:64',
            'plts_logger_sn' => 'nullable|string|max:64',
            'plts_station_id' => 'nullable|string|max:64',
        ]);

        $device->plts_provider = $validated['plts_provider'];
        $device->plts_api_base_url = $validated['plts_api_base_url'] ?? null;
        $device->plts_app_id = $validated['plts_app_id'] ?? null;
        $device->plts_account_email = $validated['plts_account_email'] ?? null;
        $device->plts_inverter_sn = $validated['plts_inverter_sn'] ?: '2605282430';
        $device->plts_logger_sn = $validated['plts_logger_sn'] ?: '1245104467';
        $device->plts_station_id = $validated['plts_station_id'] ?? null;
        $device->plts_enabled = $request->has('plts_enabled');

        if (! empty($validated['plts_app_secret'])) {
            $device->setEncryptedPltsSecret('plts_app_secret', $validated['plts_app_secret']);
        }
        if (! empty($validated['plts_account_password'])) {
            $device->setEncryptedPltsSecret('plts_account_password', $validated['plts_account_password']);
        }

        // Reset cached token agar perubahan kredensial / server langsung diuji
        $device->plts_access_token = null;
        $device->plts_token_expires_at = null;
        $device->plts_last_error = null;
        $device->save();

        $redirectUrl = route('admin.dashboard') . '?tab=pengaturan&device_code=' . $device->device_code . '#plts-config-section';

        if (! $device->hasPltsConfigured()) {
            return redirect()->to($redirectUrl)
                ->with('success', 'Pengaturan PLTS disimpan. Lengkapi AppId, AppSecret, Email, & Password lalu aktifkan untuk mulai menarik data baterai.');
        }

        $syncResult = $pltsService->syncDevice($device, true);
        if (! $syncResult['ok']) {
            return redirect()->to($redirectUrl)
                ->withErrors(['plts' => 'Konfigurasi tersimpan, namun koneksi ke server PLTS gagal: ' . $syncResult['message']]);
        }

        $soc = $syncResult['reading']?->battery_soc;
        $pv = $syncResult['reading']?->pv_power;

        return redirect()->to($redirectUrl)
            ->with('success', "Inverter Deye terhubung! Data PLTS berhasil ditarik (Baterai: {$soc}%, Panel Surya: {$pv} W).");
    }

    private function findScheduleForCurrentDashboard(int $id): Schedule
    {
        if (request()->routeIs('petani.schedules.*')) {
            return Schedule::query()
                ->whereHas('device', fn (Builder $query) => $query->where('device_code', 'SITANI-01'))
                ->findOrFail($id);
        }

        return Schedule::query()->findOrFail($id);
    }

    private function scheduleDashboardUrl(): string
    {
        $route = request()->routeIs('petani.schedules.*')
            ? 'petani.dashboard'
            : 'admin.dashboard';

        return route($route) . '?tab=jadwal';
    }
}
