<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Services\PltsCloudService;
use Illuminate\Console\Command;

class SyncPltsPowerCommand extends Command
{
    protected $signature = 'sitani:sync-plts {--device= : Kode perangkat spesifik (misal SITANI-01)}';

    protected $description = 'Sinkronisasi data baterai & daya PLTS dari Deye Cloud / Solarman OpenAPI.';

    public function handle(PltsCloudService $pltsService): int
    {
        $code = $this->option('device');
        $query = Device::query();
        if ($code) {
            $query->where('device_code', $code);
        }

        $devices = $query->get();
        $synced = 0;

        foreach ($devices as $device) {
            if (! $device->hasPltsConfigured()) {
                continue;
            }

            $result = $pltsService->syncDevice($device);
            if ($result['ok']) {
                $synced++;
                $soc = $result['reading']?->battery_soc;
                $pv = $result['reading']?->pv_power;
                $this->info("[{$device->device_code}] Sync PLTS OK (SOC: {$soc}%, PV: {$pv}W)");
            } else {
                $this->warn("[{$device->device_code}] Sync PLTS gagal: {$result['message']}");
            }
        }

        $this->line("Total perangkat PLTS tersinkron: {$synced}");

        return self::SUCCESS;
    }
}
