<?php

namespace App\Filament\Resources\WeatherLocationResource\Pages;

use App\Filament\Resources\WeatherLocationResource;
use App\Services\BmkgWeatherService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListWeatherLocations extends ListRecords
{
    protected static string $resource = WeatherLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('syncAll')
                ->label('Sync Semua')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->action(function (): void {
                    $summary = app(BmkgWeatherService::class)->syncAllActive();

                    Notification::make()
                        ->title('Sinkronisasi Cuaca Selesai')
                        ->body("{$summary['success']} berhasil, {$summary['failed']} gagal dari {$summary['total']} lokasi aktif.")
                        ->color($summary['failed'] > 0 ? 'warning' : 'success')
                        ->send();
                }),

            Actions\CreateAction::make(),
        ];
    }
}
