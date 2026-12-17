<?php

namespace App\Filament\Resources\GithubRepositoryResource\Pages;

use App\Filament\Pages\GithubMonitoring;
use App\Filament\Resources\GithubRepositoryResource;
use App\Services\GithubMonitorService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListGithubRepositories extends ListRecords
{
    protected static string $resource = GithubRepositoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('openMonitoring')
                ->label('Buka Monitoring')
                ->icon('heroicon-o-signal')
                ->color('gray')
                ->url(fn (): string => GithubMonitoring::getUrl()),

            Actions\Action::make('syncAll')
                ->label('Sync Semua')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->action(function (): void {
                    $summary = app(GithubMonitorService::class)->syncAllMonitored();

                    Notification::make()
                        ->title('Sinkronisasi Repository Selesai')
                        ->body("{$summary['success']} berhasil, {$summary['failed']} gagal dari {$summary['total']} repo aktif.")
                        ->color($summary['failed'] > 0 ? 'warning' : 'success')
                        ->send();
                }),

            Actions\CreateAction::make(),
        ];
    }
}
