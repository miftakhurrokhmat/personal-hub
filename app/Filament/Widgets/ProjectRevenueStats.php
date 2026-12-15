<?php

namespace App\Filament\Widgets;

use App\Models\Project;
use Carbon\Carbon;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;

class ProjectRevenueStats extends Widget
{
    protected static string $view = 'filament.widgets.project-revenue-stats';
    protected int | string | array $columnSpan = 'full';

    public string $selectedYear = '';

    public function mount(): void
    {
        $this->selectedYear = (string) Carbon::now()->year;
    }

    /**
     * @return array<string, string>
     */
    public function getAvailableYears(): array
    {
        $driver = DB::connection()->getDriverName();

        $yearExpression = match ($driver) {
            'pgsql'  => 'EXTRACT(YEAR FROM start_date)::int',
            'sqlite' => "CAST(strftime('%Y', start_date) AS INTEGER)",
            default  => 'YEAR(start_date)',
        };

        $years = Project::query()
            ->whereNotNull('start_date')
            ->selectRaw("DISTINCT {$yearExpression} AS year")
            ->orderByDesc('year')
            ->pluck('year')
            ->filter()
            ->map(fn($y) => (string) $y)
            ->all();

        $currentYear = (string) Carbon::now()->year;
        if (! in_array($currentYear, $years, true)) {
            array_unshift($years, $currentYear);
        }

        $options = ['all' => 'Semua Tahun'];
        foreach ($years as $year) {
            $options[$year] = "Tahun {$year}";
        }

        return $options;
    }

    /**
     * @return array<string, mixed>
     */
    public function getStatsData(): array
    {
        $roleLabels = [
            'dosen_kampus' => 'Dosen / Kampus',
            'asesor'       => 'Asesor LSP',
            'trainer'      => 'Trainer / Workshop',
            'it_sysadmin'  => 'Remote Sysadmin',
            'web_dev'      => 'Software / Web Development',
        ];

        $query = Project::query();

        if ($this->selectedYear !== '' && $this->selectedYear !== 'all') {
            $query->whereYear('start_date', (int) $this->selectedYear);
        }

        $grouped = $query
            ->selectRaw('role_context, COUNT(*) as total_projects, COALESCE(SUM(contract_value), 0) as total_revenue')
            ->groupBy('role_context')
            ->get()
            ->keyBy('role_context');

        $allRoles = collect(array_keys($roleLabels))
            ->merge($grouped->keys())
            ->unique()
            ->filter()
            ->values();

        $items = $allRoles->map(function (string $role) use ($grouped, $roleLabels): array {
            $row = $grouped->get($role);

            return [
                'role'           => $role,
                'label'          => $roleLabels[$role] ?? ucwords(str_replace('_', ' ', $role)),
                'total_projects' => (int) ($row->total_projects ?? 0),
                'total_revenue'  => (float) ($row->total_revenue ?? 0),
            ];
        })->all();

        return [
            'items'          => $items,
            'grand_revenue'  => array_sum(array_column($items, 'total_revenue')),
            'grand_projects' => array_sum(array_column($items, 'total_projects')),
        ];
    }

    public function formatRupiah(float|int $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }
}
