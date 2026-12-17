<?php

namespace App\Services;

use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class NationalHolidayService
{
    public const SOURCE_LOCATION = 'Hari Libur Nasional';

    /**
     * Sinkronkan hari libur nasional ke tabel schedule untuk satu tahun.
     *
     * Record sinkron lama pada tahun tersebut akan diganti agar perubahan
     * nama atau jumlah libur dari sumber selalu diperbarui.
     *
     * @return array{success: bool, fetched: int, created: int, removed: int, year: int, error: ?string}
     */
    public function syncYear(int $year): array
    {
        $holidays = $this->fetchHolidays($year);

        if ($holidays === null) {
            return [
                'success' => false,
                'fetched' => 0,
                'created' => 0,
                'removed' => 0,
                'year' => $year,
                'error' => 'Gagal mengambil data hari libur nasional dari internet.',
            ];
        }

        $startOfYear = Carbon::create($year, 1, 1)->startOfDay();
        $endOfYear = Carbon::create($year, 12, 31)->endOfDay();

        $existing = Schedule::query()
            ->where('category', 'pribadi')
            ->where('location_name', self::SOURCE_LOCATION)
            ->whereBetween('start_time', [$startOfYear, $endOfYear])
            ->get();

        $removed = $existing->count();
        Schedule::query()->whereKey($existing->modelKeys())->delete();

        $created = 0;

        foreach ($holidays as $holiday) {
            $date = Carbon::createFromFormat('Y-m-d', $holiday['date'])->startOfDay();

            if ((int) $date->year !== $year) {
                continue;
            }

            Schedule::create([
                'title' => $holiday['name'],
                'category' => 'pribadi',
                'status' => Schedule::STATUS_RENCANA,
                'start_time' => $date,
                'end_time' => $date->copy()->endOfDay(),
                'duration_hours' => 24,
                'location_name' => self::SOURCE_LOCATION,
            ]);

            $created++;
        }

        return [
            'success' => true,
            'fetched' => count($holidays),
            'created' => $created,
            'removed' => $removed,
            'year' => $year,
            'error' => null,
        ];
    }

    /**
     * @return array<int, array{date: string, name: string}>|null
     */
    public function fetchHolidays(int $year): ?array
    {
        $cacheKey = "national-holidays:{$year}";

        return Cache::remember($cacheKey, now()->addHours(24), function () use ($year): ?array {
            try {
                $response = Http::timeout(15)
                    ->acceptJson()
                    ->withHeaders(['User-Agent' => 'PersonalHub-NationalHolidaySync'])
                    ->get('https://api-harilibur.vercel.app/api');

                if (! $response->successful()) {
                    return null;
                }

                $payload = $response->json();

                if (! is_array($payload)) {
                    return null;
                }

                $holidays = [];

                foreach ($payload as $item) {
                    if (! is_array($item) || ($item['is_national_holiday'] ?? false) !== true) {
                        continue;
                    }

                    $dateText = trim((string) ($item['holiday_date'] ?? ''));
                    $name = trim((string) ($item['holiday_name'] ?? ''));

                    if ($dateText === '' || $name === '') {
                        continue;
                    }

                    $normalizedDate = $this->normalizeDate($dateText);

                    if ($normalizedDate === null || (int) substr($normalizedDate, 0, 4) !== $year) {
                        continue;
                    }

                    $key = $normalizedDate.'|'.$name;
                    $holidays[$key] = [
                        'date' => $normalizedDate,
                        'name' => $name,
                    ];
                }

                return array_values($holidays);
            } catch (\Throwable) {
                return null;
            }
        });
    }

    protected function normalizeDate(string $dateText): ?string
    {
        foreach (['Y-m-d', 'Y-m-j'] as $format) {
            try {
                $date = Carbon::createFromFormat($format, $dateText);

                if ($date !== false) {
                    return $date->format('Y-m-d');
                }
            } catch (\Throwable) {
                // Coba format berikutnya.
            }
        }

        return null;
    }
}
