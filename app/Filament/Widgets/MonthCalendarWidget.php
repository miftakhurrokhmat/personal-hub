<?php

namespace App\Filament\Widgets;

use App\Models\Schedule;
use Carbon\Carbon;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

class MonthCalendarWidget extends Widget
{
    protected static string $view = 'filament.widgets.month-calendar-widget';
    protected static ?int $sort = 1;
    protected int | string | array $columnSpan = 'full';

    public string $viewMode = 'month'; // 'day' | 'week' | 'month' | 'year'
    public string $currentDate;
    public string $currentMonth;

    public function mount(): void
    {
        $now = Carbon::now();
        $this->currentDate = $now->format('Y-m-d');
        $this->currentMonth = $now->format('Y-m');
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, ['day', 'week', 'month', 'year'], true)) {
            $this->viewMode = $mode;
        }
    }

    public function openDay(string $date): void
    {
        $parsed = Carbon::parse($date);
        $this->currentDate = $parsed->format('Y-m-d');
        $this->currentMonth = $parsed->format('Y-m');
        $this->viewMode = 'day';
    }

    public function prevPeriod(): void
    {
        $date = Carbon::parse($this->currentDate);
        $date = match ($this->viewMode) {
            'day'   => $date->subDay(),
            'week'  => $date->subWeek(),
            'month' => $date->subMonth(),
            'year'  => $date->subYear(),
        };

        $this->currentDate = $date->format('Y-m-d');
        $this->currentMonth = $date->format('Y-m');
    }

    public function nextPeriod(): void
    {
        $date = Carbon::parse($this->currentDate);
        $date = match ($this->viewMode) {
            'day'   => $date->addDay(),
            'week'  => $date->addWeek(),
            'month' => $date->addMonth(),
            'year'  => $date->addYear(),
        };

        $this->currentDate = $date->format('Y-m-d');
        $this->currentMonth = $date->format('Y-m');
    }

    public function prevMonth(): void
    {
        $this->prevPeriod();
    }

    public function nextMonth(): void
    {
        $this->nextPeriod();
    }

    public function goToToday(): void
    {
        $now = Carbon::now();
        $this->currentDate = $now->format('Y-m-d');
        $this->currentMonth = $now->format('Y-m');
    }

    /**
     * Ambil jadwal yang bersinggungan dengan rentang tanggal $start s.d.$end
     * (mendukung event 1 hari maupun multi-hari yang punya end_time).
     */
    protected function fetchOverlappingSchedules(Carbon $start, Carbon $end): Collection
    {
        $rangeStart = $start->copy()->startOfDay();
        $rangeEnd = $end->copy()->endOfDay();

        return Schedule::query()
            ->where('start_time', '<=', $rangeEnd)
            ->whereRaw('COALESCE(end_time, start_time) >= ?', [$rangeStart])
            ->orderBy('start_time', 'asc')
            ->get();
    }

    /**
     * Hitung posisi kolom (1..7) dan rentang hari (span) untuk event multi-hari dalam 1 minggu (Senin-Minggu).
     */
    protected function buildWeekMultiDayBars(Collection $schedules, Carbon $weekStart, Carbon $weekEnd): array
    {
        $bars = [];

        foreach ($schedules as $item) {
            $evStart = Carbon::parse($item->start_time);
            $evEnd = $item->end_time ? Carbon::parse($item->end_time) : $evStart->copy();

            // Hanya jadikan spanning bar jika melintasi lebih dari 1 hari kalender
            if ($evStart->isSameDay($evEnd)) {
                continue;
            }

            // Cek irisan dengan minggu ini
            if ($evEnd->lt($weekStart->copy()->startOfDay()) || $evStart->gt($weekEnd->copy()->endOfDay())) {
                continue;
            }

            $clampedStart = $evStart->copy()->startOfDay()->lt($weekStart->copy()->startOfDay())
                ? $weekStart->copy()->startOfDay()
                : $evStart->copy()->startOfDay();

            $clampedEnd = $evEnd->copy()->startOfDay()->gt($weekEnd->copy()->startOfDay())
                ? $weekEnd->copy()->startOfDay()
                : $evEnd->copy()->startOfDay();

            $startCol = (int)$weekStart->copy()->startOfDay()->diffInDays($clampedStart) + 1; // 1..7$spanCols = (int) $clampedStart->diffInDays($clampedEnd) + 1; // 1..7

            $bars[] = [
                'schedule'      => $item,
                'startCol'      => $startCol,
                'spanCols'      => $spanCols,
                'continuesLeft' => $evStart->copy()->startOfDay()->lt($weekStart->copy()->startOfDay()),
                'continuesRight' => $evEnd->copy()->startOfDay()->gt($weekEnd->copy()->startOfDay()),
            ];
        }

        return $bars;
    }

    protected function getViewData(): array
    {
        $date = Carbon::parse($this->currentDate);

        $periodTitle = match ($this->viewMode) {
            'day'   => $date->translatedFormat('l, d F Y'),
            'week'  => $date->copy()->startOfWeek(Carbon::MONDAY)->translatedFormat('d M') . ' – ' . $date->copy()->endOfWeek(Carbon::SUNDAY)->translatedFormat('d M Y'),
            'month' => $date->translatedFormat('F Y'),
            'year'  => $date->format('Y'),
        };

        // 1. VIEW: HARI (DAY)
        if ($this->viewMode === 'day') {
            $schedules = $this->fetchOverlappingSchedules($date, $date);

            $multiDaySchedules = $schedules->filter(function ($item) {
                $s = Carbon::parse($item->start_time);
                $e = $item->end_time ? Carbon::parse($item->end_time) : $s;
                return ! $s->isSameDay($e);
            });

            $singleDaySchedules = $schedules->filter(function ($item) use ($date) {
                $s = Carbon::parse($item->start_time);
                $e = $item->end_time ? Carbon::parse($item->end_time) : $s;
                return $s->isSameDay($e) && $s->isSameDay($date);
            });

            return [
                'periodTitle'       => $periodTitle,
                'monthTitle'        => $periodTitle,
                'dayDate'           => $date,
                'daySchedules'      => $schedules,
                'multiDaySchedules' => $multiDaySchedules,
                'schedulesByHour'   => $singleDaySchedules->groupBy(fn($item) => Carbon::parse($item->start_time)->format('H')),
            ];
        }

        // 2. VIEW: MINGGU (WEEK)
        if ($this->viewMode === 'week') {
            $startWeek = $date->copy()->startOfWeek(Carbon::MONDAY);
            $endWeek = $date->copy()->endOfWeek(Carbon::SUNDAY);

            $schedules = $this->fetchOverlappingSchedules($startWeek, $endWeek);
            $multiDayBars = $this->buildWeekMultiDayBars($schedules, $startWeek, $endWeek);

            $weekDays = [];
            for ($i = 0; $i < 7; $i++) {
                $d = $startWeek->copy()->addDays($i);
                $dateStr = $d->format('Y-m-d');

                // Ambil event harian (1 hari) pada tanggal tersebut
                $singleEvents = $schedules->filter(function ($item) use ($dateStr) {
                    $s = Carbon::parse($item->start_time);
                    $e = $item->end_time ? Carbon::parse($item->end_time) : $s;
                    return $s->isSameDay($e) && $s->format('Y-m-d') === $dateStr;
                });

                $weekDays[] = [
                    'date'      => $dateStr,
                    'dayName'   => $d->translatedFormat('D'),
                    'dayNumber' => $d->day,
                    'isToday'   => $d->isToday(),
                    'isSunday'  => $d->isSunday(),
                    'schedules' => $singleEvents,
                ];
            }

            return [
                'periodTitle'  => $periodTitle,
                'monthTitle'   => $periodTitle,
                'weekDays'     => $weekDays,
                'multiDayBars' => $multiDayBars,
            ];
        }

        // 3. VIEW: TAHUN (YEAR)
        if ($this->viewMode === 'year') {
            $startYear = $date->copy()->startOfYear();
            $endYear = $date->copy()->endOfYear();

            $schedules = $this->fetchOverlappingSchedules($startYear, $endYear);

            // Tandai semua tanggal dari start_time s.d. end_time agar titik biru muncul di seluruh rentang hari
            $activeDates = [];
            foreach ($schedules as $item) {
                $cursor = Carbon::parse($item->start_time)->startOfDay();
                $last = ($item->end_time ? Carbon::parse($item->end_time) : $cursor->copy())->startOfDay();
                while ($cursor->lte($last)) {
                    $ds = $cursor->format('Y-m-d');
                    $activeDates[$ds] = ($activeDates[$ds] ?? 0) + 1;
                    $cursor->addDay();
                }
            }

            $yearMonths = [];
            for ($m = 1; $m <= 12; $m++) {
                $mStart = Carbon::create($date->year, $m, 1);
                $gStart = $mStart->copy()->startOfWeek(Carbon::MONDAY);
                $gEnd = $mStart->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

                $cells = [];
                $cursor = $gStart->copy();
                while ($cursor->lte($gEnd)) {
                    $ds = $cursor->format('Y-m-d');
                    $cells[] = [
                        'date'           => $ds,
                        'dayNumber'      => $cursor->day,
                        'isCurrentMonth' => $cursor->month === $m,
                        'isToday'        => $cursor->isToday(),
                        'eventCount'     => $activeDates[$ds] ?? 0,
                    ];
                    $cursor->addDay();
                }

                $yearMonths[] = [
                    'monthName' => $mStart->translatedFormat('F'),
                    'cells'     => $cells,
                ];
            }

            return [
                'periodTitle' => $periodTitle,
                'monthTitle'  => $periodTitle,
                'yearMonths'  => $yearMonths,
            ];
        }

        // 4. VIEW DEFAULT: BULAN (MONTH)
        $startOfMonth = $date->copy()->startOfMonth();
        $endOfMonth = $date->copy()->endOfMonth();

        $startGrid = $startOfMonth->copy()->startOfWeek(Carbon::MONDAY);
        $endGrid = $endOfMonth->copy()->endOfWeek(Carbon::SUNDAY);

        $schedules = $this->fetchOverlappingSchedules($startGrid, $endGrid);

        $weeks = [];
        $cursor = $startGrid->copy();

        while ($cursor->lte($endGrid)) {
            $weekStart = $cursor->copy();
            $weekEnd = $cursor->copy()->addDays(6);

            $multiDayBars = $this->buildWeekMultiDayBars($schedules, $weekStart, $weekEnd);

            $weekDays = [];
            for ($d = 0; $d < 7; $d++) {
                $dayCursor = $weekStart->copy()->addDays($d);
                $currentDateStr = $dayCursor->format('Y-m-d');

                // Ambil event harian (1 hari) saja untuk daftar pill di dalam sel tanggal
                $daySchedules = $schedules->filter(function ($item) use ($currentDateStr) {
                    $s = Carbon::parse($item->start_time);
                    $e = $item->end_time ? Carbon::parse($item->end_time) : $s;
                    return $s->isSameDay($e) && $s->format('Y-m-d') === $currentDateStr;
                });

                $weekDays[] = [
                    'date'           => $currentDateStr,
                    'dayNumber'      => $dayCursor->day,
                    'isCurrentMonth' => $dayCursor->month === $date->month,
                    'isToday'        => $dayCursor->isToday(),
                    'isSunday'       => $dayCursor->isSunday(),
                    'schedules'      => $daySchedules,
                ];
            }

            $weeks[] = [
                'days'         => $weekDays,
                'multiDayBars' => $multiDayBars,
            ];

            $cursor->addDays(7);
        }

        return [
            'periodTitle' => $periodTitle,
            'monthTitle'  => $periodTitle,
            'weeks'       => $weeks,
        ];
    }
}
