<?php

namespace App\Filament\Widgets;

use App\Models\Project;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Livewire\Attributes\On;

class ProjectClientPieChart extends ChartWidget
{
    protected static ?string $heading = 'Porsi Nilai Kontrak per Client';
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
    protected function getClientBreakdown(): array
    {
        $query = Project::query()
            ->leftJoin('clients', 'projects.client_id', '=', 'clients.id');

        if ($this->selectedYear !== '' && $this->selectedYear !== 'all') {
            $query->whereYear('projects.start_date', (int) $this->selectedYear);
        }

        $rows = $query
            ->selectRaw("
                COALESCE(clients.name, 'Tanpa Client') as client_label,
                COUNT(projects.id) as total_projects,
                COALESCE(SUM(projects.contract_value), 0) as total_revenue
            ")
            ->groupBy('projects.client_id', 'clients.name')
            ->orderByDesc('total_revenue')
            ->get();

        return $rows->map(function ($row): array {
            return [
                'label'          => (string) $row->client_label,
                'total_projects' => (int) $row->total_projects,
                'total_revenue'  => (float) $row->total_revenue,
            ];
        })->all();
    }

    public function getDescription(): ?string
    {
        $breakdown = $this->getClientBreakdown();
        $totalRevenue = array_sum(array_column($breakdown, 'total_revenue'));
        $totalProjects = array_sum(array_column($breakdown, 'total_projects'));

        $periodLabel = ($this->selectedYear === '' || $this->selectedYear === 'all')
            ? 'Semua Tahun'
            : "Tahun {$this->selectedYear}";

        $formattedRevenue = 'Rp ' . number_format($totalRevenue, 0, ',', '.');

        return "{$periodLabel} — Total {$formattedRevenue} ({$totalProjects} Project)";
    }

    protected function getData(): array
    {
        $breakdown = $this->getClientBreakdown();
        $grandTotal = array_sum(array_column($breakdown, 'total_revenue'));

        $palette = [
            'rgba(59, 130, 246, 0.85)',
            'rgba(245, 158, 11, 0.85)',
            'rgba(16, 185, 129, 0.85)',
            'rgba(139, 92, 246, 0.85)',
            'rgba(239, 68, 68, 0.85)',
            'rgba(20, 184, 166, 0.85)',
            'rgba(236, 72, 153, 0.85)',
            'rgba(107, 114, 128, 0.85)',
        ];

        $labels = [];
        $values = [];
        $colors = [];

        foreach ($breakdown as $index => $row) {
            $revenue = (float) $row['total_revenue'];
            $percentage = $grandTotal > 0
                ? number_format(($revenue / $grandTotal) * 100, 1, ',', '.')
                : '0,0';

            $labels[] = "{$row['label']} ({$row['total_projects']}) — {$percentage}%";
            $values[] = $revenue;
            $colors[] = $palette[$index % count($palette)];
        }

        return [
            'datasets' => [
                [
                    'label'           => 'Nilai Kontrak (Rp)',
                    'data'            => $values,
                    'backgroundColor' => $colors,
                    'borderWidth'     => 1,
                ],
            ],
            'labels'   => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend'  => [
                    'position' => 'bottom',
                ],
                'tooltip' => [
                    'enabled' => true,
                ],
            ],
            'scales'  => [
                'x' => [
                    'display' => false,
                ],
                'y' => [
                    'display' => false,
                ],
            ],
        ];
    }
}
