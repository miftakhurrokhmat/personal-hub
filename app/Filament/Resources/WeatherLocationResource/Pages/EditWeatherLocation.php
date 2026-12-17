<?php

namespace App\Filament\Resources\WeatherLocationResource\Pages;

use App\Filament\Resources\WeatherLocationResource;
use App\Models\WeatherLocation;
use App\Services\BmkgWeatherService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditWeatherLocation extends EditRecord
{
    protected static string $resource = WeatherLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('syncNow')
                ->label('Sync BMKG')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->action(function (): void {
                    /** @var WeatherLocation $record */
                    $record = $this->getRecord();
                    $synced = app(BmkgWeatherService::class)->syncLocation($record);

                    if ($synced->sync_status === WeatherLocation::SYNC_SUCCESS) {
                        Notification::make()
                            ->title("Sinkronisasi cuaca {$synced->label} berhasil")
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title("Sinkronisasi cuaca {$synced->label} gagal")
                            ->body((string) $synced->last_sync_error)
                            ->danger()
                            ->send();
                    }
                }),

            Actions\DeleteAction::make(),
        ];
    }
}
