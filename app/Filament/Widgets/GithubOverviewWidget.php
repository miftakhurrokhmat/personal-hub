<?php

namespace App\Filament\Widgets;

use App\Models\GithubRepository;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class GithubOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected function getStats(): array
    {
        $monitored = GithubRepository::query()
            ->where('is_monitored', true)
            ->get();

        $totalMonitored = $monitored->count();
        $syncedCount = $monitored->where('sync_status', GithubRepository::SYNC_SUCCESS)->count();
        $errorCount = $monitored->where('sync_status', GithubRepository::SYNC_ERROR)->count();
        $openIssues = (int) $monitored->sum('open_issues_count');
        $openPrs = (int) $monitored->sum('open_prs_count');
        $ciPassing = $monitored->where('ci_conclusion', 'success')->count();
        $ciFailing = $monitored->whereIn('ci_conclusion', ['failure', 'timed_out'])->count();

        $syncDescription = $errorCount > 0
            ? "{$syncedCount} tersinkron · {$errorCount} gagal"
            : "{$syncedCount} tersinkron";

        $ciColor = $ciFailing > 0 ? 'danger' : ($ciPassing > 0 ? 'success' : 'gray');

        return [
            Stat::make('Repository GitHub Dimonitor', (string) $totalMonitored)
                ->description($syncDescription)
                ->descriptionIcon($errorCount > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-code-bracket-square')
                ->color($errorCount > 0 ? 'warning' : 'primary'),

            Stat::make('Open Issues & PR', (string) ($openIssues + $openPrs))
                ->description("{$openIssues} Issues · {$openPrs} Pull Requests")
                ->descriptionIcon('heroicon-m-adjustments-horizontal')
                ->color(($openIssues + $openPrs) > 0 ? 'warning' : 'success'),

            Stat::make('Status CI/CD Actions', "{$ciPassing} Pass / {$ciFailing} Fail")
                ->description($ciFailing > 0 ? 'Ada workflow yang gagal' : 'Pipeline berjalan sehat')
                ->descriptionIcon($ciFailing > 0 ? 'heroicon-m-x-circle' : 'heroicon-m-check-badge')
                ->color($ciColor),
        ];
    }
}
