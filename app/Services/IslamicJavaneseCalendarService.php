<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class IslamicJavaneseCalendarService
{
    /**
     * Siklus 5 hari pasaran Jawa.
     * Acuan: 17 Agustus 1945 = Jumat Legi.
     */
    private const PASARAN_LIST = [
        'Legi',
        'Pahing',
        'Pon',
        'Wage',
        'Kliwon',
    ];

    private const HARI_INDO = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    private const HIJRI_MONTHS_ID = [
        1  => 'Muharram',
        2  => 'Safar',
        3  => 'Rabiul Awal',
        4  => 'Rabiul Akhir',
        5  => 'Jumadil Awal',
        6  => 'Jumadil Akhir',
        7  => 'Rajab',
        8  => 'Syaban',
        9  => 'Ramadhan',
        10 => 'Syawal',
        11 => 'Zulkaidah',
        12 => 'Zulhijah',
    ];

    /**
     * Hitung pasaran Jawa (Legi, Pahing, Pon, Wage, Kliwon) untuk tanggal tertentu.
     */
    public function getPasaran(Carbon|string $date): string
    {
        $target = Carbon::parse($date)->startOfDay()->utc();
        $anchor = Carbon::create(1945, 8, 17, 0, 0, 0, 'UTC');

        $diffDays = (int) $anchor->diffInDays($target, false);
        $index = (($diffDays % 5) + 5) % 5;

        return self::PASARAN_LIST[$index];
    }

    /**
     * Hitung nama hari + pasaran Jawa (contoh: "Sabtu Wage").
     */
    public function getWeton(Carbon|string $date): string
    {
        $dt = Carbon::parse($date)->startOfDay();
        $hari = self::HARI_INDO[$dt->dayOfWeek] ?? '';

        return trim($hari . ' ' . $this->getPasaran($dt));
    }

    /**
     * Ambil data gabungan Pasaran Jawa, Weton, dan Tanggal Hijriah (via AlAdhan API)
     * untuk seluruh tanggal pada bulan Masehi tertentu, keyed by 'Y-m-d'.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getMonthCalendar(int $year, int $month, ?int $adjustment = null): array
    {
        $cacheKey = sprintf(
            'hijri_jawa_calendar_%04d_%02d_adj_%s',
            $year,
            $month,
            $adjustment ?? 'default'
        );

        return Cache::remember($cacheKey, now()->addHours(24), function () use ($year, $month, $adjustment) {
            $hijriByDate = $this->fetchHijriFromApi($year, $month, $adjustment);

            $startOfMonth = Carbon::create($year, $month, 1)->startOfMonth();
            $daysInMonth = $startOfMonth->daysInMonth;
            $result = [];

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $current = Carbon::create($year, $month, $day);
                $iso = $current->format('Y-m-d');
                $pasaran = $this->getPasaran($current);
                $weton = $this->getWeton($current);

                $hijriInfo = $hijriByDate[$iso] ?? $this->fallbackHijriForDate($current, $adjustment);

                $result[$iso] = [
                    'date'         => $iso,
                    'pasaran'      => $pasaran,
                    'weton'        => $weton,
                    'hijri_day'    => $hijriInfo['hijri_day'],
                    'hijri_month'  => $hijriInfo['hijri_month'],
                    'hijri_year'   => $hijriInfo['hijri_year'],
                    'hijri_short'  => $hijriInfo['hijri_short'],
                    'hijri_full'   => $hijriInfo['hijri_full'],
                    'holidays'     => $hijriInfo['holidays'],
                ];
            }

            return $result;
        });
    }

    /**
     * Ambil mapping tanggal Masehi ('Y-m-d') ke info Hijriah dari AlAdhan API.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function fetchHijriFromApi(int $year, int $month, ?int $adjustment = null): array
    {
        try {
            $query = [];
            if ($adjustment !== null) {
                $query['adjustment'] = $adjustment;
            }

            $response = Http::timeout(8)
                ->retry(2, 200)
                ->get("https://api.aladhan.com/v1/gToHCalendar/{$month}/{$year}", $query);

            if (! $response->successful()) {
                return [];
            }

            $map = [];
            foreach ($response->json('data', []) as $item) {
                $gregDate = $item['gregorian']['date'] ?? null; // DD-MM-YYYY
                if (! $gregDate) {
                    continue;
                }

                try {
                    $isoDate = Carbon::createFromFormat('d-m-Y', $gregDate)->format('Y-m-d');
                } catch (\Throwable) {
                    continue;
                }

                $hijri = $item['hijri'] ?? [];
                $hijriDay = (string) ($hijri['day'] ?? '');
                $monthNumber = (int) ($hijri['month']['number'] ?? 0);
                $hijriMonth = self::HIJRI_MONTHS_ID[$monthNumber] ?? ($hijri['month']['en'] ?? '');
                $hijriYear = (string) ($hijri['year'] ?? '');
                $holidays = is_array($hijri['holidays'] ?? null) ? $hijri['holidays'] : [];

                $map[$isoDate] = [
                    'hijri_day'   => $hijriDay,
                    'hijri_month' => $hijriMonth,
                    'hijri_year'  => $hijriYear,
                    'hijri_short' => trim($hijriDay . ' ' . $hijriMonth),
                    'hijri_full'  => trim($hijriDay . ' ' . $hijriMonth . ' ' . $hijriYear . ' H'),
                    'holidays'    => $holidays,
                ];
            }

            return $map;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Fallback lokal menggunakan IntlCalendar (islamic-civil / islamic) bila API tidak merespons.
     *
     * @return array<string, mixed>
     */
    protected function fallbackHijriForDate(Carbon $date, ?int $adjustment = null): array
    {
        if (! class_exists(\IntlCalendar::class)) {
            return [
                'hijri_day'   => null,
                'hijri_month' => null,
                'hijri_year'  => null,
                'hijri_short' => null,
                'hijri_full'  => null,
                'holidays'    => [],
            ];
        }

        $adjusted = $date->copy();
        if ($adjustment !== null && $adjustment !== 0) {
            $adjusted->addDays($adjustment);
        }

        $cal = \IntlCalendar::createInstance($adjusted->timezone->getName(), 'en_US@calendar=islamic-civil');
        if (! $cal) {
            $cal = \IntlCalendar::createInstance(null, 'en_US@calendar=islamic');
        }

        $cal->setTime($adjusted->getTimestampMs());

        $day = (string) $cal->get(\IntlCalendar::FIELD_DAY_OF_MONTH);
        $monthNum = ((int) $cal->get(\IntlCalendar::FIELD_ORDINAL_MONTH)) + 1;
        $year = (string) $cal->get(\IntlCalendar::FIELD_EXTENDED_YEAR);
        $monthName = self::HIJRI_MONTHS_ID[$monthNum] ?? "Bulan {$monthNum}";

        return [
            'hijri_day'   => $day,
            'hijri_month' => $monthName,
            'hijri_year'  => $year,
            'hijri_short' => trim($day . ' ' . $monthName),
            'hijri_full'  => trim($day . ' ' . $monthName . ' ' . $year . ' H'),
            'holidays'    => [],
        ];
    }
}
