<?php

namespace App\Filament\Widgets;

use App\Models\Schedule;
use App\Services\IslamicJavaneseCalendarService;
use App\Services\NationalHolidayService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

class MonthCalendarWidget extends Widget
{
    protected static string $view = 'filament.widgets.month-calendar-widget';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public string $viewMode = 'month'; // 'day' | 'week' | 'month' | 'year'

    public string $currentDate;

    public string $currentMonth;

    public bool $showJavanese = true;

    public bool $showHijri = true;

    public bool $showBpModal = false;

    /** @var array<int, string> */
    public array $activeCategories = [
        'pekerjaan',
        'desa',
        'keluarga',
        'pribadi',
    ];

    public function mount(): void
    {
        $now = Carbon::now();
        $this->currentDate = $now->format('Y-m-d');
        $this->currentMonth = $now->format('Y-m');
        $this->emitPeriodUpdated();
    }

    public function openBpModal(): void
    {
        $this->showBpModal = true;
    }

    public function closeBpModal(): void
    {
        $this->showBpModal = false;
    }

    public function createQuickSchedule(array $data): void
    {
        $validated = validator($data, [
            'title' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'category' => ['nullable', 'in:pekerjaan,desa,keluarga,pribadi'],
            'status' => ['nullable', 'in:rencana,terlaksana,batal'],
            'location_name' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $start = Carbon::parse("{$validated['date']} {$validated['start_time']}:00");
        $end = Carbon::parse("{$validated['date']} {$validated['end_time']}:00");
        $durationHours = round($start->diffInMinutes($end) / 60, 2);

        Schedule::create([
            'title' => $validated['title'],
            'start_time' => $start,
            'end_time' => $end,
            'duration_hours' => $durationHours,
            'category' => $validated['category'] ?? 'pekerjaan',
            'status' => $validated['status'] ?? Schedule::STATUS_RENCANA,
            'location_name' => $validated['location_name'] ?? null,
        ]);

        Notification::make()
            ->title('Jadwal berhasil ditambahkan')
            ->success()
            ->send();
    }

    public function createBpSchedule(array $data): void
    {
        $validated = validator($data, [
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'category' => ['nullable', 'in:pekerjaan,desa,keluarga,pribadi'],
            'status' => ['nullable', 'in:rencana,terlaksana,batal'],
            'title' => ['nullable', 'string', 'max:255'],
            'location_name' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $start = Carbon::parse($validated['start_date'])->setTime(5, 30, 0);
        $end = Carbon::parse($validated['end_date'])->setTime(5, 30, 0);

        $durationHours = $end->gt($start)
            ? round($start->diffInMinutes($end) / 60, 2)
            : 0.0;

        Schedule::create([
            'category' => $validated['category'] ?? 'pribadi',
            'status' => $validated['status'] ?? Schedule::STATUS_RENCANA,
            'title' => filled($validated['title'] ?? null) ? trim($validated['title']) : 'BP',
            'start_time' => $start,
            'end_time' => $end,
            'duration_hours' => $durationHours,
            'location_name' => $validated['location_name'] ?? null,
        ]);

        $this->showBpModal = false;

        Notification::make()
            ->title('Jadwal BP berhasil ditambahkan')
            ->body("Rentang {$start->format('d M Y')} s/d {$end->format('d M Y')} (05:30 WIB)")
            ->success()
            ->send();
    }

    public function toggleCategory(string $category): void
    {
        if (in_array($category, $this->activeCategories, true)) {
            $this->activeCategories = array_values(
                array_filter($this->activeCategories, fn (string $c): bool => $c !== $category)
            );
        } else {
            $this->activeCategories[] = $category;
        }
    }

    public function resetCategories(): void
    {
        $this->activeCategories = ['pekerjaan', 'desa', 'keluarga', 'pribadi'];
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, ['day', 'week', 'month', 'year'], true)) {
            $this->viewMode = $mode;
            $this->emitPeriodUpdated();
        }
    }

    public function openDay(string $date): void
    {
        $parsed = Carbon::parse($date);
        $this->currentDate = $parsed->format('Y-m-d');
        $this->currentMonth = $parsed->format('Y-m');
        $this->viewMode = 'day';
        $this->emitPeriodUpdated();
    }

    public function prevPeriod(): void
    {
        $date = Carbon::parse($this->currentDate);
        $date = match ($this->viewMode) {
            'day' => $date->subDay(),
            'week' => $date->subWeek(),
            'month' => $date->subMonth(),
            'year' => $date->subYear(),
        };

        $this->currentDate = $date->format('Y-m-d');
        $this->currentMonth = $date->format('Y-m');
        $this->emitPeriodUpdated();
    }

    public function nextPeriod(): void
    {
        $date = Carbon::parse($this->currentDate);
        $date = match ($this->viewMode) {
            'day' => $date->addDay(),
            'week' => $date->addWeek(),
            'month' => $date->addMonth(),
            'year' => $date->addYear(),
        };

        $this->currentDate = $date->format('Y-m-d');
        $this->currentMonth = $date->format('Y-m');
        $this->emitPeriodUpdated();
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
        $this->emitPeriodUpdated();
    }

    protected function emitPeriodUpdated(): void
    {
        $this->dispatch(
            'calendar-period-updated',
            viewMode: $this->viewMode,
            currentDate: $this->currentDate,
        );
    }

    protected function fetchOverlappingSchedules(Carbon $start, Carbon $end): Collection
    {
        $rangeStart = $start->copy()->startOfDay();
        $rangeEnd = $end->copy()->endOfDay();

        $query = Schedule::query()
            ->with('project')
            ->where('start_time', '<=', $rangeEnd)
            ->whereRaw('COALESCE(end_time, start_time) >= ?', [$rangeStart])
            ->orderBy('start_time', 'asc');

        if (empty($this->activeCategories)) {
            return collect();
        }

        if (count($this->activeCategories) < 4) {
            $query->where(function ($q) {
                $q->whereIn('category', $this->activeCategories);

                if (in_array('pribadi', $this->activeCategories, true)) {
                    $q->orWhereNull('category')->orWhere('category', '');
                }
            });
        }

        return $query->get();
    }

    protected function buildCalendarMeta(Carbon $start, Carbon $end): array
    {
        /** @var IslamicJavaneseCalendarService $service */
        $service = app(IslamicJavaneseCalendarService::class);

        $months = [];
        $cursor = $start->copy()->startOfMonth();
        $limit = $end->copy()->startOfMonth();

        while ($cursor->lte($limit)) {
            $key = $cursor->format('Y-m');
            if (! isset($months[$key])) {
                $months[$key] = [(int) $cursor->year, (int) $cursor->month];
            }
            $cursor->addMonth();
        }

        $meta = [];
        foreach ($months as [$yr, $mo]) {
            $meta = array_merge($meta, $service->getMonthCalendar($yr, $mo));
        }

        return $meta;
    }

    protected function computePrecisionHours(Schedule $item): float
    {
        $start = Carbon::parse($item->start_time);

        if (! empty($item->end_time)) {
            $end = Carbon::parse($item->end_time);
            if ($end->gt($start)) {
                return round($start->diffInMinutes($end) / 60, 2);
            }
        }

        if (is_numeric($item->duration_hours) && (float) $item->duration_hours > 0) {
            return round((float) $item->duration_hours, 2);
        }

        return 1.0;
    }

    public static function formatHoursComma(float $hours): string
    {
        $formatted = rtrim(rtrim(number_format($hours, 2, '.', ''), '0'), '.');

        return str_replace('.', ',', $formatted !== '' ? $formatted : '0');
    }

    protected function buildWeekMultiDayBars(Collection $schedules, Carbon $weekStart, Carbon $weekEnd): array
    {
        $bars = [];

        foreach ($schedules as $item) {
            $evStart = Carbon::parse($item->start_time);
            $evEnd = $item->end_time ? Carbon::parse($item->end_time) : $evStart->copy();

            if ($evStart->isSameDay($evEnd)) {
                continue;
            }

            if ($evEnd->lt($weekStart->copy()->startOfDay()) || $evStart->gt($weekEnd->copy()->endOfDay())) {
                continue;
            }

            $clampedStart = $evStart->copy()->startOfDay()->lt($weekStart->copy()->startOfDay())
                ? $weekStart->copy()->startOfDay()
                : $evStart->copy()->startOfDay();

            $clampedEnd = $evEnd->copy()->startOfDay()->gt($weekEnd->copy()->startOfDay())
                ? $weekEnd->copy()->startOfDay()
                : $evEnd->copy()->startOfDay();

            $startCol = (int) $weekStart->copy()->startOfDay()->diffInDays($clampedStart) + 1;
            $spanCols = (int) $clampedStart->diffInDays($clampedEnd) + 1;

            $bars[] = [
                'schedule' => $item,
                'startCol' => $startCol,
                'spanCols' => $spanCols,
                'continuesLeft' => $evStart->copy()->startOfDay()->lt($weekStart->copy()->startOfDay()),
                'continuesRight' => $evEnd->copy()->startOfDay()->gt($weekEnd->copy()->startOfDay()),
            ];
        }

        return $bars;
    }

    protected function buildTimedBlocks(Collection $singleEvents, int $gridStartHour = 6, int $gridEndHour = 22): array
    {
        $blocks = [];
        $gridMaxHour = $gridEndHour + 1;

        foreach ($singleEvents as $index => $item) {
            $start = Carbon::parse($item->start_time);
            $startFloat = $start->hour + ($start->minute / 60);

            $rawDuration = $this->computePrecisionHours($item);
            $clampedStart = max($startFloat, (float) $gridStartHour);
            $clampedEnd = min($startFloat + $rawDuration, (float) $gridMaxHour);
            $visibleDuration = max(0.25, round($clampedEnd - $clampedStart, 2));

            $blocks[] = [
                'schedule' => $item,
                'start_hour_float' => $clampedStart,
                'span_hours' => $visibleDuration,
                'actual_hours' => $rawDuration,
                'hours_label' => self::formatHoursComma($rawDuration).' Jam',
                'z_index' => 3 + $index,
            ];
        }

        return $blocks;
    }

    protected function getViewData(): array
    {
        $date = Carbon::parse($this->currentDate);
        $currentDateStr = $date->format('Y-m-d');

        $periodTitle = match ($this->viewMode) {
            'day' => $date->translatedFormat('l, d F Y'),
            'week' => $date->copy()->startOfWeek(Carbon::MONDAY)->translatedFormat('d M').' – '.$date->copy()->endOfWeek(Carbon::SUNDAY)->translatedFormat('d M Y'),
            'month' => $date->translatedFormat('F Y'),
            'year' => $date->format('Y'),
        };

        // 1. VIEW: HARI (DAY)
        if ($this->viewMode === 'day') {
            $schedules = $this->fetchOverlappingSchedules($date, $date);
            $calendarMeta = $this->buildCalendarMeta($date->copy()->subMonth(), $date->copy()->addMonth());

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
                'periodTitle' => $periodTitle,
                'monthTitle' => $periodTitle,
                'dayDate' => $date,
                'dayMeta' => $calendarMeta[$currentDateStr] ?? null,
                'calendarMeta' => $calendarMeta,
                'daySchedules' => $schedules,
                'multiDaySchedules' => $multiDaySchedules,
                'dayTimedBlocks' => $this->buildTimedBlocks($singleDaySchedules, 5, 23),
                'schedulesByHour' => $singleDaySchedules->groupBy(fn ($item) => Carbon::parse($item->start_time)->format('H')),
            ];
        }

        // 2. VIEW: MINGGU (WEEK)
        if ($this->viewMode === 'week') {
            $startWeek = $date->copy()->startOfWeek(Carbon::MONDAY);
            $endWeek = $date->copy()->endOfWeek(Carbon::SUNDAY);

            $schedules = $this->fetchOverlappingSchedules($startWeek, $endWeek);
            $multiDayBars = $this->buildWeekMultiDayBars($schedules, $startWeek, $endWeek);
            $calendarMeta = $this->buildCalendarMeta($startWeek, $endWeek);

            $weekDays = [];
            for ($i = 0; $i < 7; $i++) {
                $d = $startWeek->copy()->addDays($i);
                $dateStr = $d->format('Y-m-d');

                $singleEvents = $schedules->filter(function ($item) use ($dateStr) {
                    $s = Carbon::parse($item->start_time);
                    $e = $item->end_time ? Carbon::parse($item->end_time) : $s;

                    return $s->isSameDay($e) && $s->format('Y-m-d') === $dateStr;
                });

                $weekDays[] = [
                    'date' => $dateStr,
                    'dayName' => $d->translatedFormat('D'),
                    'dayNumber' => $d->day,
                    'isToday' => $d->isToday(),
                    'isSunday' => $d->isSunday(),
                    'meta' => $calendarMeta[$dateStr] ?? null,
                    'schedules' => $singleEvents,
                    'timedBlocks' => $this->buildTimedBlocks($singleEvents, 6, 22),
                ];
            }

            return [
                'periodTitle' => $periodTitle,
                'monthTitle' => $periodTitle,
                'weekDays' => $weekDays,
                'multiDayBars' => $multiDayBars,
                'calendarMeta' => $calendarMeta,
            ];
        }

        // 3. VIEW: TAHUN (YEAR)
        if ($this->viewMode === 'year') {
            $startYear = $date->copy()->startOfYear();
            $endYear = $date->copy()->endOfYear();

            $schedules = $this->fetchOverlappingSchedules($startYear, $endYear);
            $calendarMeta = $this->buildCalendarMeta($startYear, $endYear);

            $activeDates = [];
            $statusByDate = [];
            foreach ($schedules as $item) {
                $st = $item->status ?: Schedule::STATUS_RENCANA;
                $cursor = Carbon::parse($item->start_time)->startOfDay();
                $last = ($item->end_time ? Carbon::parse($item->end_time) : $cursor->copy())->startOfDay();
                while ($cursor->lte($last)) {
                    $ds = $cursor->format('Y-m-d');
                    $activeDates[$ds] = ($activeDates[$ds] ?? 0) + 1;
                    $statusByDate[$ds][$st] = true;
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
                    $dayStatuses = $statusByDate[$ds] ?? [];
                    $cells[] = [
                        'date' => $ds,
                        'dayNumber' => $cursor->day,
                        'isCurrentMonth' => $cursor->month === $m,
                        'isToday' => $cursor->isToday(),
                        'eventCount' => $activeDates[$ds] ?? 0,
                        'hasTerlaksana' => ! empty($dayStatuses[Schedule::STATUS_TERLAKSANA]),
                        'hasBatal' => ! empty($dayStatuses[Schedule::STATUS_BATAL]),
                        'meta' => $calendarMeta[$ds] ?? null,
                    ];
                    $cursor->addDay();
                }

                $yearMonths[] = [
                    'monthName' => $mStart->translatedFormat('F'),
                    'cells' => $cells,
                ];
            }

            return [
                'periodTitle' => $periodTitle,
                'monthTitle' => $periodTitle,
                'yearMonths' => $yearMonths,
                'calendarMeta' => $calendarMeta,
            ];
        }

        // 4. VIEW DEFAULT: BULAN (MONTH)
        $startOfMonth = $date->copy()->startOfMonth();
        $endOfMonth = $date->copy()->endOfMonth();

        $startGrid = $startOfMonth->copy()->startOfWeek(Carbon::MONDAY);
        $endGrid = $endOfMonth->copy()->endOfWeek(Carbon::SUNDAY);

        $schedules = $this->fetchOverlappingSchedules($startGrid, $endGrid);
        $calendarMeta = $this->buildCalendarMeta($startGrid, $endGrid);

        $weeks = [];
        $cursor = $startGrid->copy();

        while ($cursor->lte($endGrid)) {
            $weekStart = $cursor->copy();
            $weekEnd = $cursor->copy()->addDays(6);

            $multiDayBars = $this->buildWeekMultiDayBars($schedules, $weekStart, $weekEnd);

            $weekDays = [];
            for ($d = 0; $d < 7; $d++) {
                $dayCursor = $weekStart->copy()->addDays($d);
                $dayStr = $dayCursor->format('Y-m-d');

                $daySchedules = $schedules->filter(function ($item) use ($dayStr) {
                    $s = Carbon::parse($item->start_time);
                    $e = $item->end_time ? Carbon::parse($item->end_time) : $s;

                    return $s->isSameDay($e) && $s->format('Y-m-d') === $dayStr;
                });

                $weekDays[] = [
                    'date' => $dayStr,
                    'dayNumber' => $dayCursor->day,
                    'isCurrentMonth' => $dayCursor->month === $date->month,
                    'isToday' => $dayCursor->isToday(),
                    'isSunday' => $dayCursor->isSunday(),
                    'meta' => $calendarMeta[$dayStr] ?? null,
                    'schedules' => $daySchedules,
                ];
            }

            $weeks[] = [
                'days' => $weekDays,
                'multiDayBars' => $multiDayBars,
            ];

            $cursor->addDays(7);
        }

        return [
            'periodTitle' => $periodTitle,
            'monthTitle' => $periodTitle,
            'weeks' => $weeks,
            'calendarMeta' => $calendarMeta,
        ];
    }

    public function syncNationalHolidays(): void
    {
        $year = (int) Carbon::parse($this->currentDate)->year;
        $result = app(NationalHolidayService::class)->syncYear($year);

        if (! $result['success']) {
            Notification::make()
                ->title("Sinkronisasi hari libur {$year} gagal")
                ->body((string) $result['error'])
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title("Hari libur nasional {$year} berhasil disinkronkan")
            ->body("{$result['created']} hari libur dimasukkan, {$result['removed']} data lama diperbarui.")
            ->success()
            ->send();

        if (! in_array('pribadi', $this->activeCategories, true)) {
            $this->activeCategories[] = 'pribadi';
        }

        $this->dispatch('$refresh');

        $this->emitPeriodUpdated();
    }
}
