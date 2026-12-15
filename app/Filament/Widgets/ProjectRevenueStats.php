<?php

namespace App\Filament\Widgets;

use App\Models\Project;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class ProjectRevenueStats extends ChartWidget
{
    protected static ?string $heading = 'Pendapatan per Tipe Pekerjaan';
    protected static ?string $maxHeight = '320px';

    public ?string $filter = null;

    public function mount(): void
    {
        $this->filter ??= (string) Carbon::now()->year;
        parent::mount();
    }

    public function updatedFilter(): void
    {
        $activeFilter = $this->filter ?? (string) Carbon::now()->year;
        $this->dispatch('project-year-filter-updated', year: $activeFilter);
    }

    /**
     * @return array<string, string>
     */
    protected function getFilters(): ?array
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
     * @return array<int, array<string, mixed>>
     */
    public function getRoleMetrics(): array
    {
        $roleLabels = [
            'dosen_kampus' => 'Dosen / Kampus',
            'asesor'       => 'Asesor LSP',
            'trainer'      => 'Trainer / Workshop',
            'it_sysadmin'  => 'Remote Sysadmin',
            'web_dev'      => 'Software / Web Dev',
        ];

        $activeFilter = $this->filter ?? (string) Carbon::now()->year;

        $query = Project::query();

        if ($activeFilter !== '' && $activeFilter !== 'all') {
            $query->whereYear('start_date', (int) $activeFilter);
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

        return $allRoles->map(function (string $role) use ($grouped, $roleLabels): array {
            $row = $grouped->get($role);

            return [
                'role'           => $role,
                'label'          => $roleLabels[$role] ?? ucwords(str_replace('_', ' ', $role)),
                'total_projects' => (int) ($row->total_projects ?? 0),
                'total_revenue'  => (float) ($row->total_revenue ?? 0),
            ];
        })->all();
    }

    public function getDescription(): ?string
    {
        $metrics = $this->getRoleMetrics();
        $totalRevenue = array_sum(array_column($metrics, 'total_revenue'));
        $totalProjects = array_sum(array_column($metrics, 'total_projects'));

        $formattedRevenue = 'Rp ' . number_format($totalRevenue, 0, ',', '.');

        return "Total: {$formattedRevenue} ({$totalProjects} Project)";
    }

    protected function getData(): array
    {
        $metrics = $this->getRoleMetrics();

        // Label multi-baris agar tegak dan tidak berdempetan
        $labels = array_map(
            fn(array $m) => [$m['label'], "({$m['total_projects']} project)"],
            $metrics
        );

        $revenues = array_map(
            fn(array $m) => $m['total_revenue'],
            $metrics
        );

        return [
            'datasets' => [
                [
                    'label'           => 'Pendapatan (Rp)',
                    'data'            => $revenues,
                    'backgroundColor' => [
                        'rgba(59, 130, 246, 0.8)',
                        'rgba(245, 158, 11, 0.8)',
                        'rgba(16, 185, 129, 0.8)',
                        'rgba(107, 114, 128, 0.8)',
                        'rgba(139, 92, 246, 0.8)',
                    ],
                    'borderColor'     => [
                        'rgb(59, 130, 246)',
                        'rgb(245, 158, 11)',
                        'rgb(16, 185, 129)',
                        'rgb(107, 114, 128)',
                        'rgb(139, 92, 246)',
                    ],
                    'borderWidth'     => 1,
                    'borderRadius'    => 6,
                ],
            ],
            'labels'   => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales'  => [
                'x' => [
                    'ticks' => [
                        'maxRotation' => 0,
                        'minRotation' => 0,
                        'autoSkip'    => false,
                        'font'        => [
                            'size' => 11,
                        ],
                    ],
                ],
                'y' => [
                    'beginAtZero' => true,
                ],
            ],
        ];
    }
}
