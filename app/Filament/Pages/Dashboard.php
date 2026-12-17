<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\CashflowChartWidget;
use App\Filament\Widgets\FinancialHealthOverview;
use App\Filament\Widgets\GithubOverviewWidget;
use App\Filament\Widgets\MonthCalendarWidget;
use App\Filament\Widgets\PendingInvoicesWidget;
use App\Filament\Widgets\WeatherForecastWidget;
use App\Filament\Widgets\WorkLifeOverview;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static string $view = 'filament.pages.dashboard';

    public string $activeTab = 'agenda';

    public function mount(): void
    {
        $role = session('active_role', 'all');

        $this->activeTab = match ($role) {
            'manajer' => 'keuangan',
            default => 'agenda',
        };
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function getWidgets(): array
    {
        $role = session('active_role', 'all');

        // Jika mode Manajer: Widget kalender langsung disembunyikan
        if ($role === 'manajer') {
            return [
                FinancialHealthOverview::class,
                CashflowChartWidget::class,
                PendingInvoicesWidget::class,
            ];
        }

        // Jika mode Warga: Widget keuangan disembunyikan total
        if ($role === 'warga') {
            return [
                MonthCalendarWidget::class,
                WeatherForecastWidget::class,
                WorkLifeOverview::class,
            ];
        }

        // Jika mode Developer: Tampilkan kalender, cuaca, ritme kerja, dan ringkasan monitoring GitHub
        if ($role === 'developer') {
            return [
                MonthCalendarWidget::class,
                WeatherForecastWidget::class,
                WorkLifeOverview::class,
                GithubOverviewWidget::class,
            ];
        }

        // Jika mode Master (all): Tampilkan sesuai tombol tab yang diklik
        if ($this->activeTab === 'keuangan') {
            return [
                FinancialHealthOverview::class,
                CashflowChartWidget::class,
                PendingInvoicesWidget::class,
            ];
        }

        return [
            MonthCalendarWidget::class,
            WeatherForecastWidget::class,
            WorkLifeOverview::class,
        ];
    }
}
