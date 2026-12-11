<?php

namespace App\Filament\Resources\ScheduleResource\Pages;

use App\Filament\Resources\ScheduleResource;
use App\Models\Schedule;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditSchedule extends EditRecord
{
    protected static string $resource = ScheduleResource::class;

    protected bool $applyTimeToAllSessions = false;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->applyTimeToAllSessions = (bool) ($data['apply_time_to_all_sessions'] ?? false);
        unset($data['apply_time_to_all_sessions']);

        if (! empty($data['start_time']) && ! empty($data['end_time'])) {
            $newStart = Carbon::parse($data['start_time']);
            $newEnd = Carbon::parse($data['end_time']);

            if ($newEnd->lessThan($newStart)) {
                $newEnd->addDay();
            }

            $data['duration_hours'] = round($newStart->diffInMinutes($newEnd) / 60, 2);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if (! $this->applyTimeToAllSessions) {
            return;
        }

        /** @var Schedule $record */
        $record = $this->getRecord();

        if (empty($record->start_time) || empty($record->end_time)) {
            return;
        }

        $newStart = Carbon::parse($record->start_time);
        $newEnd = Carbon::parse($record->end_time);

        if ($newEnd->lessThan($newStart)) {
            $newEnd->addDay();
        }

        $updatedCount = ScheduleResource::syncTimeToSiblingSessions($record, $newStart, $newEnd);

        Notification::make()
            ->title('Jam pertemuan diperbarui')
            ->body("Berhasil menyamakan jam pada {$updatedCount} jadwal pertemuan lainnya.")
            ->success()
            ->send();
    }
}
