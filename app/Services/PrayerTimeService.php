<?php

namespace App\Services;

use App\Models\WeatherLocation;
use Carbon\Carbon;

class PrayerTimeService
{
    /**
     * Hitung jadwal shalat harian berdasarkan koordinat lokasi.
     *
     * Sudut mengikuti ketentuan umum Kementerian Agama RI:
     * Subuh -20°, Isya -18°, dan matahari terbenam -0.833°.
     *
     * @return array{imsak: string, subuh: string, terbit: string, dzuhur: string, ashar: string, maghrib: string, isya: string}
     */
    public function calculate(WeatherLocation $location, ?Carbon $date = null): array
    {
        $timezone = $location->timezone ?: 'Asia/Jakarta';
        $date = ($date ?? Carbon::now($timezone))->copy()->setTimezone($timezone)->startOfDay();
        $latitude = (float) ($location->latitude ?? -7.0);
        $longitude = (float) ($location->longitude ?? 110.0);

        $solar = $this->solarCoordinates($date->dayOfYear);
        $equationOfTime = $solar['equation_of_time'];
        $declination = $solar['declination'];

        $solarNoon = 720 - (4 * $longitude) - $equationOfTime;
        $timezoneOffset = $date->offset / 60;

        $sunrise = $solarNoon - (4 * $this->hourAngle($latitude, $declination, -0.833));
        $fajr = $solarNoon - (4 * $this->hourAngle($latitude, $declination, -20));
        $isha = $solarNoon + (4 * $this->hourAngle($latitude, $declination, -18));
        $sunset = $solarNoon + (4 * $this->hourAngle($latitude, $declination, -0.833));
        $asrAltitude = $this->asrAltitude($latitude, $declination, 1.04);
        $asr = $solarNoon + (4 * $this->hourAngle($latitude, $declination, $asrAltitude));

        $toLocalTime = fn (float $utcMinutes): string => $this->minutesToTime($utcMinutes + $timezoneOffset);

        return [
            'imsak' => $toLocalTime($fajr - 8),
            'subuh' => $toLocalTime($fajr + 2),
            'terbit' => $toLocalTime($sunrise),
            'dzuhur' => $toLocalTime($solarNoon + 4),
            'ashar' => $toLocalTime($asr),
            'maghrib' => $toLocalTime($sunset),
            'isya' => $toLocalTime($isha - 2),
        ];
    }

    /**
     * @return array{equation_of_time: float, declination: float}
     */
    protected function solarCoordinates(int $dayOfYear): array
    {
        $gamma = (2 * pi() / 365) * ($dayOfYear - 1);

        $equationOfTime = 229.18 * (
            0.000075
            + 0.001868 * cos($gamma)
            - 0.032077 * sin($gamma)
            - 0.014615 * cos(2 * $gamma)
            - 0.040849 * sin(2 * $gamma)
        );

        $declinationRadians = 0.006918
            - 0.399912 * cos($gamma)
            + 0.070257 * sin($gamma)
            - 0.006758 * cos(2 * $gamma)
            + 0.000907 * sin(2 * $gamma)
            - 0.002697 * cos(3 * $gamma)
            + 0.00148 * sin(3 * $gamma);

        return [
            'equation_of_time' => $equationOfTime,
            'declination' => rad2deg($declinationRadians),
        ];
    }

    protected function hourAngle(float $latitude, float $declination, float $altitude): float
    {
        $latitudeRadians = deg2rad($latitude);
        $declinationRadians = deg2rad($declination);
        $altitudeRadians = deg2rad($altitude);

        $cosHourAngle = (
            sin($altitudeRadians)
            - sin($latitudeRadians) * sin($declinationRadians)
        ) / (cos($latitudeRadians) * cos($declinationRadians));

        return rad2deg(acos(max(-1, min(1, $cosHourAngle))));
    }

    protected function asrAltitude(float $latitude, float $declination, float $factor): float
    {
        return rad2deg(atan2(
            1,
            $factor + tan(deg2rad(abs($latitude - $declination)))
        ));
    }

    protected function minutesToTime(float $minutes): string
    {
        $minutes = (int) round($minutes);

        if ($minutes < 0) {
            $minutes += 1440;
        }

        if ($minutes >= 1440) {
            $minutes %= 1440;
        }

        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        return sprintf('%02d:%02d', $hours, $mins);
    }

    protected function normalizeDegrees(float $degrees): float
    {
        $degrees %= 360;

        return $degrees < 0 ? $degrees + 360 : $degrees;
    }
}
