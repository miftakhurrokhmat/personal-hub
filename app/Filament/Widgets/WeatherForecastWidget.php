<?php

namespace App\Filament\Widgets;

use App\Models\WeatherForecast;
use App\Models\WeatherLocation;
use App\Services\BmkgWeatherService;
use App\Services\PrayerTimeService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class WeatherForecastWidget extends Widget
{
    protected static string $view = 'filament.widgets.weather-forecast-widget';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function syncNow(): void
    {
        $locations = $this->getLocations();

        if ($locations->isEmpty()) {
            Notification::make()
                ->title('Belum ada lokasi cuaca aktif')
                ->body('Tambahkan lokasi melalui menu Lokasi Cuaca BMKG.')
                ->warning()
                ->send();

            return;
        }

        $successful = 0;
        $failed = 0;

        foreach ($locations as $location) {
            try {
                $synced = app(BmkgWeatherService::class)->syncLocation($location);
                $synced->sync_status === WeatherLocation::SYNC_SUCCESS ? $successful++ : $failed++;
            } catch (\Throwable $exception) {
                $failed++;
                Log::warning('Gagal menyinkronkan prakiraan cuaca.', [
                    'weather_location_id' => $location->getKey(),
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $notification = Notification::make()
            ->title("Sinkronisasi cuaca selesai: {$successful} berhasil, {$failed} gagal")
            ->body('Lokasi aktif yang ditampilkan di dashboard telah diproses.')
            ->seconds(6);

        if ($failed > 0) {
            $notification->warning();
        } else {
            $notification->success();
        }

        $notification->send();
    }

    /**
     * @return Collection<int, WeatherLocation>
     */
    public function getLocations(): Collection
    {
        return WeatherLocation::query()
            ->where('is_active', true)
            ->orderByDesc('is_primary')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Lokasi aktif pertama berdasarkan prioritas tampil.
     */
    public function getLocation(): ?WeatherLocation
    {
        return $this->getLocations()->first();
    }

    /**
     * Slot prakiraan yang paling relevan saat ini (mendatang atau terakhir terlewat).
     */
    public function getCurrentForecast(WeatherLocation $location): ?WeatherForecast
    {
        $now = Carbon::now();

        $upcoming = WeatherForecast::query()
            ->where('weather_location_id', $location->getKey())
            ->where('forecast_at', '>=', $now)
            ->orderBy('forecast_at')
            ->first();

        return $upcoming ?? WeatherForecast::query()
            ->where('weather_location_id', $location->getKey())
            ->where('forecast_at', '<', $now)
            ->orderByDesc('forecast_at')
            ->first();
    }

    /**
     * @return Collection<int, WeatherForecast>
     */
    public function getUpcomingForecasts(WeatherLocation $location, int $limit = 8): Collection
    {
        return WeatherForecast::query()
            ->where('weather_location_id', $location->getKey())
            ->where('forecast_at', '>=', Carbon::now()->startOfHour())
            ->orderBy('forecast_at')
            ->limit($limit)
            ->get();
    }

    protected function getViewData(): array
    {
        $locations = $this->getLocations()->map(fn (WeatherLocation $location): array => [
            'location' => $location,
            'areaSummary' => $location->getAreaSummaryAttribute(),
            'isSynced' => $location->sync_status === WeatherLocation::SYNC_SUCCESS,
            'currentForecast' => $this->getCurrentForecast($location),
            'upcomingForecasts' => $this->getUpcomingForecasts($location, 8),
            'lastSyncedLabel' => $location->last_synced_at?->diffForHumans(),
            'prayerTimes' => app(PrayerTimeService::class)->calculate($location),
        ]);

        return ['locations' => $locations];
    }
}
