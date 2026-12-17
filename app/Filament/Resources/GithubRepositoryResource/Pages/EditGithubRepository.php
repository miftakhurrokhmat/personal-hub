<?php

namespace App\Filament\Resources\GithubRepositoryResource\Pages;

use App\Filament\Resources\GithubRepositoryResource;
use App\Models\GithubRepository;
use App\Services\GithubMonitorService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditGithubRepository extends EditRecord
{
    protected static string $resource = GithubRepositoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('syncNow')
                ->label('Sync GitHub')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->action(function (): void {
                    /** @var GithubRepository $record */
                    $record = $this->getRecord();
                    $synced = app(GithubMonitorService::class)->syncRepository($record);

                    if ($synced->sync_status === GithubRepository::SYNC_SUCCESS) {
                        Notification::make()
                            ->title("Sinkronisasi {$synced->full_name} berhasil")
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title("Sinkronisasi {$synced->full_name} gagal")
                            ->body((string) $synced->last_sync_error)
                            ->danger()
                            ->send();
                    }
                }),

            Actions\DeleteAction::make(),
        ];
    }
}
