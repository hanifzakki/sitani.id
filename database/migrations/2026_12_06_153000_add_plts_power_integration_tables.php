<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            if (! Schema::hasColumn('devices', 'plts_provider')) {
                $table->string('plts_provider', 32)->nullable()->default('deye_cloud');
            }
            if (! Schema::hasColumn('devices', 'plts_api_base_url')) {
                $table->string('plts_api_base_url')->nullable();
            }
            if (! Schema::hasColumn('devices', 'plts_app_id')) {
                $table->string('plts_app_id')->nullable();
            }
            if (! Schema::hasColumn('devices', 'plts_app_secret')) {
                $table->text('plts_app_secret')->nullable();
            }
            if (! Schema::hasColumn('devices', 'plts_account_email')) {
                $table->string('plts_account_email')->nullable();
            }
            if (! Schema::hasColumn('devices', 'plts_account_password')) {
                $table->text('plts_account_password')->nullable();
            }
            if (! Schema::hasColumn('devices', 'plts_inverter_sn')) {
                $table->string('plts_inverter_sn', 64)->nullable()->default('2605282430');
            }
            if (! Schema::hasColumn('devices', 'plts_logger_sn')) {
                $table->string('plts_logger_sn', 64)->nullable()->default('1245104467');
            }
            if (! Schema::hasColumn('devices', 'plts_station_id')) {
                $table->string('plts_station_id', 64)->nullable();
            }
            if (! Schema::hasColumn('devices', 'plts_enabled')) {
                $table->boolean('plts_enabled')->default(false);
            }
            if (! Schema::hasColumn('devices', 'plts_access_token')) {
                $table->text('plts_access_token')->nullable();
            }
            if (! Schema::hasColumn('devices', 'plts_token_expires_at')) {
                $table->timestamp('plts_token_expires_at')->nullable();
            }
            if (! Schema::hasColumn('devices', 'plts_last_sync_at')) {
                $table->timestamp('plts_last_sync_at')->nullable();
            }
            if (! Schema::hasColumn('devices', 'plts_last_error')) {
                $table->string('plts_last_error', 500)->nullable();
            }
        });

        if (! Schema::hasTable('power_readings')) {
            Schema::create('power_readings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('device_id')->constrained('devices')->cascadeOnDelete();
                $table->string('provider', 32)->default('deye_cloud');
                $table->string('inverter_sn', 64)->nullable();
                $table->decimal('battery_soc', 5, 2)->nullable();
                $table->decimal('battery_voltage', 6, 2)->nullable();
                $table->decimal('battery_current', 7, 2)->nullable();
                $table->decimal('battery_power', 8, 2)->nullable();
                $table->decimal('battery_charge_power', 8, 2)->nullable();
                $table->decimal('battery_discharge_power', 8, 2)->nullable();
                $table->string('battery_status', 32)->nullable();
                $table->decimal('pv_power', 8, 2)->nullable();
                $table->decimal('load_power', 8, 2)->nullable();
                $table->decimal('grid_power', 8, 2)->nullable();
                $table->decimal('daily_pv_kwh', 8, 2)->nullable();
                $table->decimal('daily_charge_kwh', 8, 2)->nullable();
                $table->decimal('daily_discharge_kwh', 8, 2)->nullable();
                $table->decimal('daily_load_kwh', 8, 2)->nullable();
                $table->string('device_state', 32)->nullable();
                $table->timestamp('source_collected_at')->nullable();
                $table->json('raw_payload')->nullable();
                $table->timestamps();

                $table->index(['device_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('power_readings');

        Schema::table('devices', function (Blueprint $table) {
            $columns = [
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
            foreach ($columns as $col) {
                if (Schema::hasColumn('devices', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
