<?php

namespace App\Filament\Widgets;

use App\Models\Schedule;
use Carbon\Carbon;
use Filament\Widgets\Widget;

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

    // Tetap dipertahankan agar kompatibel jika dipanggil dari Blade lama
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
            $schedules = Schedule::query()
                ->whereBetween('start_time', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
                ->orderBy('start_time', 'asc')
                ->get();

            return [
                'periodTitle'     => $periodTitle,
                'monthTitle'      => $periodTitle,
                'dayDate'         => $date,
                'daySchedules'    => $schedules,
                'schedulesByHour' => $schedules->groupBy(fn($item) => Carbon::parse($item->start_time)->format('H')),
            ];
        }

        // 2. VIEW: MINGGU (WEEK)
        if ($this->viewMode === 'week') {
            $startWeek = $date->copy()->startOfWeek(Carbon::MONDAY);
            $endWeek = $date->copy()->endOfWeek(Carbon::SUNDAY);

            $schedules = Schedule::query()
                ->whereBetween('start_time', [$startWeek->copy()->startOfDay(), $endWeek->copy()->endOfDay()])
                ->orderBy('start_time', 'asc')
                ->get();

            $weekDays = [];
            for ($i = 0; $i < 7; $i++) {
                $d = $startWeek->copy()->addDays($i);
                $dateStr = $d->format('Y-m-d');

                $weekDays[] = [
                    'date'      => $dateStr,
                    'dayName'   => $d->translatedFormat('D'),
                    'dayNumber' => $d->day,
                    'isToday'   => $d->isToday(),
                    'isSunday'  => $d->isSunday(),
                    'schedules' => $schedules->filter(fn($item) => Carbon::parse($item->start_time)->format('Y-m-d') === $dateStr),
                ];
            }

            return [
                'periodTitle' => $periodTitle,
                'monthTitle'  => $periodTitle,
                'weekDays'    => $weekDays,
            ];
        }

        // 3. VIEW: TAHUN (YEAR)
        if ($this->viewMode === 'year') {
            $startYear = $date->copy()->startOfYear();
            $endYear = $date->copy()->endOfYear();

            $schedules = Schedule::query()
                ->whereBetween('start_time', [$startYear->copy()->startOfDay(), $endYear->copy()->endOfDay()])
                ->orderBy('start_time', 'asc')
                ->get();

            $groupedByDate = $schedules->groupBy(fn($item) => Carbon::parse($item->start_time)->format('Y-m-d'));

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
                        'schedules'      => $groupedByDate->get($ds, collect()),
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

        $schedules = Schedule::query()
            ->where('start_time', '>=', $startGrid->copy()->startOfDay())
            ->where('start_time', '<=', $endGrid->copy()->endOfDay())
            ->orderBy('start_time', 'asc')
            ->get();

        $days = [];
        $cursor = $startGrid->copy();

        while ($cursor->lte($endGrid)) {
            $currentDateStr = $cursor->format('Y-m-d');

            $daySchedules = $schedules->filter(function ($item) use ($currentDateStr) {
                return Carbon::parse($item->start_time)->format('Y-m-d') === $currentDateStr;
            });

            $days[] = [
                'date'           => $currentDateStr,
                'dayNumber'      => $cursor->day,
                'isCurrentMonth' => $cursor->month === $date->month,
                'isToday'        => $cursor->isToday(),
                'isSunday'       => $cursor->isSunday(),
                'schedules'      => $daySchedules,
            ];

            $cursor->addDay();
        }

        return [
            'periodTitle' => $periodTitle,
            'monthTitle'  => $periodTitle,
            'weeks'       => array_chunk($days, 7),
        ];
    }
}
