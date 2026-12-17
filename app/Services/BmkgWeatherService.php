<?php

namespace App\Services;

use App\Models\WeatherForecast;
use App\Models\WeatherLocation;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class BmkgWeatherService
{
    /**
     * Build the HTTP client used for BMKG API requests.
     */
    protected function client(): PendingRequest
    {
        return Http::timeout(15)
            ->acceptJson()
            ->withHeaders([
                'User-Agent' => 'PersonalHub-BmkgWeather',
            ]);
    }

    protected function endpoint(): string
    {
        return (string) config('services.bmkg.api_url', 'https://api.bmkg.go.id/publik/prakiraan-cuaca');
    }

    /**
     * Fetch the raw BMKG forecast payload for a single ADM4 code.
     *
     * @return array{ok: bool, data: array<string, mixed>|null, error: string|null}
     */
    public function fetchForecasts(string $adm4Code): array
    {
        $code = trim($adm4Code);

        if ($code === '') {
            return [
                'ok' => false,
                'data' => null,
                'error' => 'Kode ADM4 lokasi belum diisi.',
            ];
        }

        try {
            $response = $this->client()->get($this->endpoint(), ['adm4' => $code]);

            if ($response->failed()) {
                return [
                    'ok' => false,
                    'data' => null,
                    'error' => $this->formatApiError($response),
                ];
            }

            /** @var array<string, mixed> $payload */
            $payload = $response->json() ?? [];

            if (! is_array($payload['data'] ?? null)) {
                return [
                    'ok' => false,
                    'data' => null,
                    'error' => 'Respons BMKG tidak memuat data prakiraan cuaca.',
                ];
            }

            return [
                'ok' => true,
                'data' => $payload,
                'error' => null,
            ];
        } catch (Throwable $exception) {
            return [
                'ok' => false,
                'data' => null,
                'error' => Str::limit($exception->getMessage(), 500),
            ];
        }
    }

    /**
     * Synchronize forecast records and administrative metadata for a single location.
     */
    public function syncLocation(WeatherLocation $location): WeatherLocation
    {
        $result = $this->fetchForecasts((string) $location->adm4_code);

        if (! $result['ok'] || ! is_array($result['data'])) {
            $location->update([
                'sync_status' => WeatherLocation::SYNC_ERROR,
                'last_synced_at' => now(),
                'last_sync_error' => Str::limit((string) ($result['error'] ?? 'Gagal mengambil prakiraan cuaca BMKG.'), 500),
            ]);

            return $location->fresh() ?? $location;
        }

        try {
            /** @var array<string, mixed> $payload */
            $payload = $result['data'];
            $timezone = $this->extractNamedTimezone($payload) ?? (string) ($location->timezone ?? 'Asia/Jakarta');

            foreach ($this->collectForecastEntries($payload) as $entry) {
                $forecastAt = $this->parseLocalForecastTime($entry, $timezone);

                if ($forecastAt === null) {
                    continue;
                }

                WeatherForecast::updateOrCreate(
                    [
                        'weather_location_id' => $location->getKey(),
                        'forecast_at' => $forecastAt,
                    ],
                    [
                        'utc_at' => $this->parseDate($entry['utc_datetime'] ?? $entry['datetime'] ?? null),
                        'analysis_date' => $this->parseDate($entry['analysis_date'] ?? null),
                        'temperature' => $this->pickFloat($entry['t'] ?? null),
                        'humidity' => $this->pickInt($entry['hu'] ?? null),
                        'cloud_cover' => $this->pickInt($entry['tcc'] ?? null),
                        'weather_code' => $this->pickInt($entry['weather'] ?? null),
                        'weather_desc' => $this->pickString($entry['weather_desc'] ?? null),
                        'weather_desc_en' => $this->pickString($entry['weather_desc_en'] ?? null),
                        'wind_speed' => $this->pickFloat($entry['ws'] ?? null),
                        'wind_direction' => $this->pickString($entry['wd'] ?? null),
                        'wind_direction_to' => $this->pickString($entry['wd_to'] ?? null),
                        'wind_direction_deg' => $this->pickInt($entry['wd_deg'] ?? null),
                        'visibility_meters' => $this->pickInt($entry['vs'] ?? null),
                        'visibility_text' => $this->pickString($entry['vs_text'] ?? null),
                        'icon_url' => $this->pickString($entry['image'] ?? null),
                    ],
                );
            }

            // Prakiraan yang sudah lewat hari tidak lagi dibutuhkan oleh widget.
            WeatherForecast::query()
                ->where('weather_location_id', $location->getKey())
                ->where('forecast_at', '<', now()->startOfDay())
                ->delete();

            $location->update([
                ...$this->extractAreaMetadata($payload),
                'sync_status' => WeatherLocation::SYNC_SUCCESS,
                'last_synced_at' => now(),
                'last_sync_error' => null,
            ]);
        } catch (Throwable $exception) {
            $location->update([
                'sync_status' => WeatherLocation::SYNC_ERROR,
                'last_synced_at' => now(),
                'last_sync_error' => Str::limit($exception->getMessage(), 500),
            ]);
        }

        return $location->fresh() ?? $location;
    }

    /**
     * Synchronize every active weather location.
     *
     * @return array{total: int, success: int, failed: int}
     */
    public function syncAllActive(): array
    {
        $locations = WeatherLocation::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $success = 0;
        $failed = 0;

        foreach ($locations as $location) {
            $synced = $this->syncLocation($location);

            if ($synced->sync_status === WeatherLocation::SYNC_SUCCESS) {
                $success++;
            } else {
                $failed++;
            }
        }

        return [
            'total' => $locations->count(),
            'success' => $success,
            'failed' => $failed,
        ];
    }

    /**
     * Flatten BMKG `data[].cuaca` structure which nests forecast entries per 3-hour block.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function collectForecastEntries(array $payload): array
    {
        $entries = [];

        foreach ((array) ($payload['data'] ?? []) as $group) {
            if (! is_array($group) || ! is_array($group['cuaca'] ?? null)) {
                continue;
            }

            foreach ($group['cuaca'] as $block) {
                if (! is_array($block)) {
                    continue;
                }

                if (array_key_exists('local_datetime', $block) || array_key_exists('datetime', $block)) {
                    $entries[] = $block;

                    continue;
                }

                foreach ($block as $entry) {
                    if (is_array($entry)) {
                        $entries[] = $entry;
                    }
                }
            }
        }

        return $entries;
    }

    /**
     * Administrative metadata used to enrich the location record after syncing.
     *
     * @return array<string, mixed>
     */
    protected function extractAreaMetadata(array $payload): array
    {
        $area = $payload['lokasi'] ?? null;

        if (! is_array($area) && is_array($payload['data'] ?? null)) {
            $firstGroup = $payload['data'][0] ?? null;

            if (is_array($firstGroup) && is_array($firstGroup['lokasi'] ?? null)) {
                $area = $firstGroup['lokasi'];
            }
        }

        if (! is_array($area)) {
            return [];
        }

        $metadata = array_filter([
            'province_name' => $this->pickString($area['provinsi'] ?? null),
            'city_name' => $this->pickString($area['kotkab'] ?? null),
            'district_name' => $this->pickString($area['kecamatan'] ?? null),
            'village_name' => $this->pickString($area['desa'] ?? null),
            'latitude' => $this->pickFloat($area['lat'] ?? null),
            'longitude' => $this->pickFloat($area['lon'] ?? null),
        ], fn (mixed $value): bool => $value !== null);

        $timezone = $this->extractNamedTimezone($payload);

        if ($timezone !== null) {
            $metadata['timezone'] = $timezone;
        }

        return $metadata;
    }

    protected function extractNamedTimezone(array $payload): ?string
    {
        $timezone = null;

        if (is_array($payload['lokasi'] ?? null)) {
            $timezone = $this->pickString($payload['lokasi']['timezone'] ?? null);
        }

        if ($timezone === null && is_array($payload['data'] ?? null)) {
            $firstGroup = $payload['data'][0] ?? null;

            if (is_array($firstGroup) && is_array($firstGroup['lokasi'] ?? null)) {
                $timezone = $this->pickString($firstGroup['lokasi']['timezone'] ?? null);
            }
        }

        if ($timezone === null || ! str_contains($timezone, '/')) {
            return null;
        }

        return $timezone;
    }

    protected function parseLocalForecastTime(array $entry, string $timezone): ?Carbon
    {
        $local = $entry['local_datetime'] ?? null;

        if (is_string($local) && trim($local) !== '') {
            return Carbon::parse($local, $timezone);
        }

        $utc = $this->parseDate($entry['datetime'] ?? $entry['utc_datetime'] ?? null);

        if ($utc === null) {
            return null;
        }

        try {
            return $utc->setTimezone($timezone);
        } catch (Throwable) {
            return $utc;
        }
    }

    protected function formatApiError(Response $response): string
    {
        $payload = $response->json();
        $message = is_array($payload) && isset($payload['message'])
            ? (string) $payload['message']
            : (string) ($response->reason() ?? 'BMKG API error');

        return "HTTP {$response->status()}: {$message}";
    }

    protected function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    protected function pickString(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }

    protected function pickFloat(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }

    protected function pickInt(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
