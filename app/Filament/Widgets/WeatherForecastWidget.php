<?php

namespace App\Filament\Widgets;

use App\Models\WeatherForecast;
use App\Models\WeatherLocation;
use App\Services\BmkgWeatherService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

class WeatherForecastWidget extends Widget
{
    protected static string $view = 'filament.widgets.weather-forecast-widget';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function syncNow(): void
    {
        $location = $this->getLocation();

        if ($location === null) {
            Notification::make()
                ->title('Belum ada lokasi cuaca aktif')
                ->body('Tambahkan lokasi melalui menu Lokasi Cuaca BMKG.')
                ->warning()
                ->send();

            return;
        }

        $synced = app(BmkgWeatherService::class)->syncLocation($location);

        if ($synced->sync_status === WeatherLocation::SYNC_SUCCESS) {
            Notification::make()
                ->title("Prakiraan cuaca {$synced->label} diperbarui")
                ->body($synced->getAreaSummaryAttribute())
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title("Gagal sinkronisasi cuaca {$synced->label}")
                ->body((string) $synced->last_sync_error)
                ->danger()
                ->send();
        }
    }

    /**
     * Lokasi utama aktif, atau lokasi aktif pertama berdasarkan urutan.
     */
    public function getLocation(): ?WeatherLocation
    {
        return WeatherLocation::query()
            ->where('is_active', true)
            ->orderByDesc('is_primary')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();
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
        $location = $this->getLocation();

        return [
            'location' => $location,
            'areaSummary' => $location?->getAreaSummaryAttribute(),
            'isSynced' => $location?->sync_status === WeatherLocation::SYNC_SUCCESS,
            'currentForecast' => $location ? $this->getCurrentForecast($location) : null,
            'upcomingForecasts' => $location ? $this->getUpcomingForecasts($location, 8) : collect(),
            'lastSyncedLabel' => $location?->last_synced_at?->diffForHumans(),
        ];
    }
}
