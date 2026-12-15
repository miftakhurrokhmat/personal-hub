<?php

namespace App\Filament\Resources\ProjectResource\Pages;

use App\Filament\Resources\ProjectResource;
use App\Filament\Widgets\ProjectClientPieChart;
use App\Filament\Widgets\ProjectRevenueStats;
use App\Models\Project;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\DB;

class ListProjects extends ListRecords
{
    protected static string $resource = ProjectResource::class;
    protected static string $view = 'filament.resources.project-resource.pages.list-projects';

    public string $selectedYear = '';

    public function mount(): void
    {
        parent::mount();
        $this->selectedYear = (string) Carbon::now()->year;
    }

    public function updatedSelectedYear(): void
    {
        $year = $this->selectedYear !== '' ? $this->selectedYear : 'all';
        $this->dispatch('project-year-filter-updated', year: $year);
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

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ProjectRevenueStats::class,
            ProjectClientPieChart::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int | string | array
    {
        return [
            'default' => 1,
            'lg'      => 2,
        ];
    }
}
