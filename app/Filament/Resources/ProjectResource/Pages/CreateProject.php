<?php

namespace App\Filament\Resources\ProjectResource\Pages;

use App\Filament\Resources\ProjectResource;
use App\Models\Schedule;
use App\Models\Task;
use Carbon\Carbon;
use Filament\Resources\Pages\CreateRecord;

class CreateProject extends CreateRecord
{
    protected static string $resource = ProjectResource::class;

    protected array $sessionConfig = [
        'generate_sessions'         => false,
        'session_activity_name'     => null,
        'sessions_count'            => 16,
        'session_start_time'        => '08:00',
        'session_end_time'          => '09:00',
        'session_location_name'     => null,
        'sync_sessions_to_schedule' => true,
    ];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $activityName = isset($data['session_activity_name'])
            ? trim((string) $data['session_activity_name'])
            : '';

        $locationName = isset($data['session_location_name'])
            ? trim((string) $data['session_location_name'])
            : '';

        $this->sessionConfig = [
            'generate_sessions'         => (bool) ($data['generate_sessions'] ?? false),
            'session_activity_name'     => $activityName !== '' ? $activityName : null,
            'sessions_count'            => max(1, (int) ($data['sessions_count'] ?? 16)),
            'session_start_time'        => $data['session_start_time'] ?? '08:00',
            'session_end_time'          => $data['session_end_time'] ?? '09:00',
            'session_location_name'     => $locationName !== '' ? $locationName : null,
            'sync_sessions_to_schedule' => (bool) ($data['sync_sessions_to_schedule'] ?? true),
        ];

        unset(
            $data['generate_sessions'],
            $data['session_activity_name'],
            $data['sessions_count'],
            $data['session_start_time'],
            $data['session_end_time'],
            $data['session_location_name'],
            $data['sync_sessions_to_schedule'],
        );

        return $data;
    }

    protected function parseTimeParts(mixed $value, int $fallbackHour, int $fallbackMinute = 0): array
    {
        if ($value instanceof \DateTimeInterface) {
            $parsed = Carbon::instance($value);
            return [(int) $parsed->format('H'), (int) $parsed->format('i'), (int) $parsed->format('s')];
        }

        if (is_string($value) && trim($value) !== '') {
            $parsed = Carbon::parse($value);
            return [(int) $parsed->format('H'), (int) $parsed->format('i'), (int) $parsed->format('s')];
        }

        return [$fallbackHour, $fallbackMinute, 0];
    }

    protected function afterCreate(): void
    {
        if (! $this->sessionConfig['generate_sessions']) {
            return;
        }

        $project = $this->getRecord();
        $count = $this->sessionConfig['sessions_count'];
        $syncSchedule = $this->sessionConfig['sync_sessions_to_schedule'];
        $activityName = $this->sessionConfig['session_activity_name'];
        $locationName = $this->sessionConfig['session_location_name'];

        [$startHour, $startMinute, $startSecond] = $this->parseTimeParts(
            $this->sessionConfig['session_start_time'],
            8,
            0
        );

        [$endHour, $endMinute, $endSecond] = $this->parseTimeParts(
            $this->sessionConfig['session_end_time'],
            9,
            0
        );

        $baseDate = ! empty($project->start_date)
            ? Carbon::parse($project->start_date)->startOfDay()
            : Carbon::today();

        $today = Carbon::today();

        for ($i = 0; $i < $count; $i++) {
            $meetingNumber = $i + 1;
            $sessionDate = $baseDate->copy()->addWeeks($i)->startOfDay();

            $sessionTitle = $activityName !== null
                ? "{$activityName} ke-{$meetingNumber}"
                : "{$project->title} - Pertemuan ke-{$meetingNumber}";

            $status = $sessionDate->lt($today) ? 'done' : 'todo';

            Task::create([
                'project_id'   => $project->getKey(),
                'order_column' => $meetingNumber,
                'title'        => $sessionTitle,
                'status'       => $status,
                'due_date'     => $sessionDate->format('Y-m-d'),
                'notes'        => 'Tersinkron dengan Schedule',
            ]);

            if ($syncSchedule) {
                $startDateTime = $sessionDate->copy()->setTime($startHour, $startMinute, $startSecond);
                $endDateTime = $sessionDate->copy()->setTime($endHour, $endMinute, $endSecond);

                if ($endDateTime->lessThan($startDateTime)) {
                    $endDateTime->addDay();
                }

                $diffMinutes = $startDateTime->diffInMinutes($endDateTime);
                $durationHours = round($diffMinutes / 60, 2);

                Schedule::create([
                    'project_id'     => $project->getKey(),
                    'category'       => 'pekerjaan',
                    'title'          => $sessionTitle,
                    'start_time'     => $startDateTime,
                    'end_time'       => $endDateTime,
                    'duration_hours' => $durationHours,
                    'city_id'        => null,
                    'location_name'  => $locationName,
                    'notes'          => 'Tersinkron dengan Task',
                ]);
            }
        }
    }
}
