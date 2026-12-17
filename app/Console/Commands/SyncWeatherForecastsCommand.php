<?php

namespace App\Console\Commands;

use App\Models\WeatherLocation;
use App\Services\BmkgWeatherService;
use Illuminate\Console\Command;

class SyncWeatherForecastsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'weather:sync {--location= : ID atau kode ADM4 lokasi cuaca tertentu}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronisasi prakiraan cuaca BMKG untuk lokasi cuaca yang aktif';

    public function handle(BmkgWeatherService $weatherService): int
    {
        $locationFilter = $this->option('location');

        if (filled($locationFilter)) {
            $location = WeatherLocation::query()
                ->where('id', $locationFilter)
                ->orWhere('adm4_code', (string) $locationFilter)
                ->first();

            if (! $location) {
                $this->error("Lokasi cuaca [{$locationFilter}] tidak ditemukan.");

                return self::FAILURE;
            }

            $synced = $weatherService->syncLocation($location);
            if ($synced->sync_status === WeatherLocation::SYNC_SUCCESS) {
                $this->info("Berhasil sinkronisasi prakiraan cuaca {$synced->label}.");

                return self::SUCCESS;
            }

            $this->error("Gagal sinkronisasi {$synced->label}: {$synced->last_sync_error}");

            return self::FAILURE;
        }

        $summary = $weatherService->syncAllActive();
        $this->info("Sinkronisasi cuaca selesai: {$summary['success']} berhasil, {$summary['failed']} gagal dari {$summary['total']} lokasi aktif.");

        return $summary['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
