<?php

namespace App\Filament\Widgets;

use App\Models\Project;
use Carbon\Carbon;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Livewire\Attributes\On;

class ProjectRevenueStats extends ChartWidget
{
    protected static ?string $heading = 'Pendapatan per Tipe Pekerjaan';
    protected static ?string $maxHeight = '320px';

    public string $selectedYear = '';

    public function mount(): void
    {
        $this->selectedYear = (string) Carbon::now()->year;
        parent::mount();
    }

    #[On('project-year-filter-updated')]
    public function syncYearFilter(string $year): void
    {
        $this->selectedYear = $year;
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

        $activeFilter = $this->selectedYear !== '' ? $this->selectedYear : (string) Carbon::now()->year;

        $query = Project::query();

        if ($activeFilter !== 'all') {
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

        // Pecah label panjang menjadi beberapa baris pendek agar tidak melebar ke samping
        $labels = array_map(function (array $m): array {
            $lines = match ($m['role']) {
                'dosen_kampus' => ['Dosen /', 'Kampus'],
                'asesor'       => ['Asesor', 'LSP'],
                'trainer'      => ['Trainer /', 'Workshop'],
                'it_sysadmin'  => ['Remote', 'Sysadmin'],
                'web_dev'      => ['Software /', 'Web Dev'],
                default        => [$m['label']],
            };

            $lines[] = "({$m['total_projects']} project)";

            return $lines;
        }, $metrics);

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
                'legend'  => [
                    'display' => false,
                ],
                'tooltip' => [
                    'enabled'   => true,
                    'callbacks' => [
                        'title' => RawJs::make(<<<'JS'
                            (items) => {
                                if (!items.length) return '';
                                const raw = items[0].label ?? '';
                                return raw
                                    .replace(/,\s*/g, ' ')
                                    .replace(/\s+\/\s+/g, ' / ')
                                    .replace(/\s+/g, ' ')
                                    .trim();
                            }
                        JS),
                        'label' => RawJs::make(<<<'JS'
                            (ctx) => {
                                const val = Number(ctx.parsed?.y ?? 0);
                                const formatted = new Intl.NumberFormat('id-ID').format(val);
                                return ' Pendapatan: Rp ' + formatted;
                            }
                        JS),
                    ],
                ],
            ],
            'scales'  => [
                'x' => [
                    'ticks' => [
                        'maxRotation' => 0,
                        'minRotation' => 0,
                        'autoSkip'    => false,
                        'padding'     => 4,
                        'font'        => [
                            'size' => 10,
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
