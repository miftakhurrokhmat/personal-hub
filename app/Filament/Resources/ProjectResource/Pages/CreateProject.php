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
        'sessions_count'            => 16,
        'session_start_time'        => '08:00',
        'session_end_time'          => '09:00',
        'sync_sessions_to_schedule' => true,
    ];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->sessionConfig = [
            'generate_sessions'         => (bool) ($data['generate_sessions'] ?? false),
            'sessions_count'            => max(1, (int) ($data['sessions_count'] ?? 16)),
            'session_start_time'        => $data['session_start_time'] ?? '08:00',
            'session_end_time'          => $data['session_end_time'] ?? '09:00',
            'sync_sessions_to_schedule' => (bool) ($data['sync_sessions_to_schedule'] ?? true),
        ];

        unset(
            $data['generate_sessions'],
            $data['sessions_count'],
            $data['session_start_time'],
            $data['session_end_time'],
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
            $taskTitle = "{$project->title} - Pertemuan ke-{$meetingNumber}";

            // Tanggal sudah lewat dari hari ini -> Selesai ('done'), selainnya -> To Do ('todo')
            $status = $sessionDate->lt($today) ? 'done' : 'todo';

            Task::create([
                'project_id'   => $project->getKey(),
                'order_column' => $meetingNumber,
                'title'        => $taskTitle,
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
                    'title'          => $taskTitle,
                    'start_time'     => $startDateTime,
                    'end_time'       => $endDateTime,
                    'duration_hours' => $durationHours,
                    'city_id'        => null,
                    'location_name'  => null,
                    'notes'          => 'Tersinkron dengan Task',
                ]);
            }
        }
    }
}
