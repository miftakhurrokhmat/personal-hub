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
    protected ?string $syncedLocationName = null;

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

        $this->syncedLocationName = isset($data['location_name']) && trim((string) $data['location_name']) !== ''
            ? trim((string) $data['location_name'])
            : null;

        if (! empty($data['start_time']) && ! empty($data['end_time'])) {
            $newStart = Carbon::parse($data['start_time']);
            $newEnd = Carbon::parse($data['end_time']);

            if ($newEnd->lessThan($newStart)) {
                $newEnd->addDay();
            }

            $computedDuration = round($newStart->diffInMinutes($newEnd) / 60, 2);

            // Jika user tidak mengisi duration_hours, atau start/end berubah sedangkan duration_hours belum diubah manual,
            // gunakan durasi hasil selisih waktu mulai dan selesai.
            $originalStart = $this->record->start_time ? Carbon::parse($this->record->start_time)->format('Y-m-d H:i:s') : null;
            $originalEnd = $this->record->end_time ? Carbon::parse($this->record->end_time)->format('Y-m-d H:i:s') : null;
            $timeChanged = $newStart->format('Y-m-d H:i:s') !== $originalStart || $newEnd->format('Y-m-d H:i:s') !== $originalEnd;

            if (! isset($data['duration_hours']) || $data['duration_hours'] === '') {
                $data['duration_hours'] = $computedDuration;
            } elseif ($timeChanged && (float) $data['duration_hours'] === (float) $this->record->duration_hours) {
                $data['duration_hours'] = $computedDuration;
            } else {
                $data['duration_hours'] = round((float) $data['duration_hours'], 2);
            }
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

        $updatedCount = ScheduleResource::syncSessionsFromEditedRecord(
            $record,
            $newStart,
            $newEnd,
            $this->syncedLocationName
        );

        Notification::make()
            ->title('Pertemuan diperbarui')
            ->body("Berhasil menyamakan data pada {$updatedCount} jadwal pertemuan lainnya.")
            ->success()
            ->send();
    }
}
