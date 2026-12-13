<?php

namespace App\Filament\Widgets;

use App\Models\MonthlyTarget;
use App\Models\Schedule;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;

class WorkLifeOverview extends BaseWidget
{
    protected static ?int $sort = 2;

    public string $viewMode = 'month'; // 'day' | 'week' | 'month' | 'year'
    public string $currentDate;

    public function mount(): void
    {
        $this->currentDate = Carbon::now()->format('Y-m-d');
    }

    #[On('calendar-period-updated')]
    public function updatePeriod(string $viewMode, string $currentDate): void
    {
        if (in_array($viewMode, ['day', 'week', 'month', 'year'], true)) {
            $this->viewMode = $viewMode;
        }

        $this->currentDate = Carbon::parse($currentDate)->format('Y-m-d');
    }

    protected function countWeekdays(Carbon $start, Carbon $end): int
    {
        $count = 0;
        $cursor = $start->copy()->startOfDay();
        $last = $end->copy()->startOfDay();

        while ($cursor->lte($last)) {
            if ($cursor->isWeekday()) {
                $count++;
            }
            $cursor->addDay();
        }

        return $count;
    }

    protected function sumOverlappingHours(Collection $schedules, Carbon $periodStart, Carbon $periodEnd): float
    {
        $total = 0.0;
        $pStart = $periodStart->copy()->startOfDay();
        $pEnd = $periodEnd->copy()->endOfDay();

        foreach ($schedules as $item) {
            $evStart = Carbon::parse($item->start_time);
            $evEnd = $item->end_time
                ? Carbon::parse($item->end_time)
                : $evStart->copy()->addHours((float) ($item->duration_hours ?? 1));

            if ($evEnd->lte($evStart)) {
                $evEnd = $evStart->copy()->addHours((float) ($item->duration_hours ?? 1));
            }

            $overlapStart = $evStart->gt($pStart) ? $evStart : $pStart;
            $overlapEnd = $evEnd->lt($pEnd) ? $evEnd : $pEnd;

            if ($overlapEnd->gt($overlapStart)) {
                $totalSeconds = max(1, $evStart->diffInSeconds($evEnd));
                $overlapSeconds = $overlapStart->diffInSeconds($overlapEnd);
                $ratio = min(1, $overlapSeconds / $totalSeconds);

                $baseHours = (float) ($item->duration_hours ?? ($totalSeconds / 3600));
                $total += $baseHours * $ratio;
            }
        }

        return round($total, 1);
    }

    protected function formatHours(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
    }

    protected function getStats(): array
    {
        $refDate = Carbon::parse($this->currentDate);
        $target = MonthlyTarget::where('period', $refDate->format('Y-m'))->first();
        $weeklyCap = (float) ($target?->weekly_work_cap_hours ?? 40);

        [$periodStart, $periodEnd, $workCap, $restThreshold, $titles, $emptyTexts] = match ($this->viewMode) {
            'day' => [
                $refDate->copy()->startOfDay(),
                $refDate->copy()->endOfDay(),
                $refDate->isWeekday() ? round($weeklyCap / 5, 1) : 0.0,
                round(15 / 5, 1),
                [
                    'work'    => 'Jam Kerja Hari Ini',
                    'village' => 'Sosial Warga Desa (Hari Ini)',
                    'family'  => 'Keluarga & Istirahat (Hari Ini)',
                ],
                [
                    'village' => 'Belum ada agenda desa terlaksana hari ini',
                    'family'  => 'Perlu tambah waktu rehat hari ini',
                ],
            ],
            'month' => [
                $refDate->copy()->startOfMonth(),
                $refDate->copy()->endOfMonth(),
                round($weeklyCap * ($this->countWeekdays($refDate->copy()->startOfMonth(), $refDate->copy()->endOfMonth()) / 5), 1),
                round(15 * ($refDate->daysInMonth / 7), 1),
                [
                    'work'    => 'Jam Kerja Bulan Ini',
                    'village' => 'Sosial Warga Desa (Bulan Ini)',
                    'family'  => 'Keluarga & Istirahat (Bulan Ini)',
                ],
                [
                    'village' => 'Belum ada agenda desa terlaksana bulan ini',
                    'family'  => 'Perlu tambah waktu rehat bulan ini',
                ],
            ],
            'year' => [
                $refDate->copy()->startOfYear(),
                $refDate->copy()->endOfYear(),
                round($weeklyCap * ($this->countWeekdays($refDate->copy()->startOfYear(), $refDate->copy()->endOfYear()) / 5), 1),
                round(15 * ($refDate->daysInYear / 7), 1),
                [
                    'work'    => 'Jam Kerja Tahun Ini',
                    'village' => 'Sosial Warga Desa (Tahun Ini)',
                    'family'  => 'Keluarga & Istirahat (Tahun Ini)',
                ],
                [
                    'village' => 'Belum ada agenda desa terlaksana tahun ini',
                    'family'  => 'Perlu tambah waktu rehat tahun ini',
                ],
            ],
            default => [
                $refDate->copy()->startOfWeek(Carbon::MONDAY),
                $refDate->copy()->endOfWeek(Carbon::SUNDAY),
                $weeklyCap,
                15.0,
                [
                    'work'    => 'Jam Kerja Pekan Ini',
                    'village' => 'Sosial Warga Desa (Pekan Ini)',
                    'family'  => 'Keluarga & Istirahat (Pekan Ini)',
                ],
                [
                    'village' => 'Belum ada agenda desa terlaksana pekan ini',
                    'family'  => 'Perlu tambah waktu rehat',
                ],
            ],
        };

        $schedules = Schedule::query()
            ->where('status', Schedule::STATUS_TERLAKSANA)
            ->where('start_time', '<=', $periodEnd->copy()->endOfDay())
            ->whereRaw('COALESCE(end_time, start_time) >= ?', [$periodStart->copy()->startOfDay()])
            ->get();

        $workHours = $this->sumOverlappingHours($schedules->where('category', 'pekerjaan'), $periodStart, $periodEnd);
        $villageHours = $this->sumOverlappingHours($schedules->where('category', 'desa'), $periodStart, $periodEnd);
        $familyHours = $this->sumOverlappingHours($schedules->whereIn('category', ['keluarga', 'pribadi']), $periodStart, $periodEnd);

        $isOverwork = $workHours > $workCap;
        $isNearCap = ! $isOverwork && $workCap > 0 && $workHours >= ($workCap * 0.85);

        $workColor = $isOverwork ? 'danger' : ($isNearCap ? 'warning' : 'success');
        $workStatus = $isOverwork
            ? 'BAHAYA: Melebihi batas standar kerja!'
            : ($isNearCap ? 'Mendekati limit jam kerja' : 'Kapasitas kerja ideal');

        $workText = $this->formatHours($workHours) . ' / ' . $this->formatHours($workCap) . ' Jam';
        $villageText = $this->formatHours($villageHours) . ' Jam';
        $familyText = $this->formatHours($familyHours) . ' Jam';

        return [
            Stat::make($titles['work'], $workText)
                ->description($workStatus)
                ->descriptionIcon($isOverwork ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-badge')
                ->color($workColor),

            Stat::make($titles['village'], $villageText)
                ->description($villageHours > 0 ? 'Aktif bermasyarakat' : $emptyTexts['village'])
                ->descriptionIcon('heroicon-m-user-group')
                ->color('info'),

            Stat::make($titles['family'], $familyText)
                ->description($familyHours < $restThreshold ? $emptyTexts['family'] : 'Waktu domestik terjaga')
                ->descriptionIcon('heroicon-m-home')
                ->color($familyHours < $restThreshold ? 'warning' : 'success'),
        ];
    }
}
