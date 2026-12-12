<?php

namespace App\Filament\Resources\ScheduleResource\Pages;

use App\Filament\Resources\ScheduleResource;
use App\Models\Schedule;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSchedule extends CreateRecord
{
    protected static string $resource = ScheduleResource::class;

    public function form(Form $form): Form
    {
        return parent::form($form)
            ->schema([
                ...parent::form($form)->getComponents(),

                Forms\Components\Section::make('Perulangan Jadwal (Recurrence)')
                    ->schema([
                        Forms\Components\Select::make('repeat_type')
                            ->label('Pola Perulangan')
                            ->options([
                                'none'              => 'Tidak berulang (1 jadwal)',
                                'weekly_year'       => 'Mingguan (tiap 7 hari dalam tahun aktif)',
                                'weekly_next_year'  => 'Mingguan (tiap 7 hari untuk setahun ke depan)',
                                'selapan_year'      => 'Selapan (tiap 35 hari dalam tahun aktif)',
                                'selapan_next_year' => 'Selapan (tiap 35 hari untuk setahun ke depan)',
                                'monthly_year'      => 'Bulanan (tiap 1 bulan dalam tahun aktif)',
                                'monthly_next_year' => 'Bulanan (tiap 1 bulan untuk setahun ke depan)',
                                'weekly_count'      => 'Mingguan sejumlah kali (tiap 7 hari sebanyak N kali)',
                            ])
                            ->default('none')
                            ->live(),

                        Forms\Components\TextInput::make('repeat_count')
                            ->label('Jumlah Pertemuan / Pekan (Kali)')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(104)
                            ->default(4)
                            ->visible(fn(Forms\Get $get): bool => $get('repeat_type') === 'weekly_count')
                            ->helperText('Masukkan berapa kali jadwal mingguan akan dibuat.'),

                        Forms\Components\Toggle::make('append_session_number')
                            ->label('Tambahkan urutan sesi ("ke-1", "ke-2", ...)')
                            ->default(true)
                            ->visible(fn(Forms\Get $get): bool => ($get('repeat_type') ?? 'none') !== 'none'),
                    ])
                    ->columns(2),
            ]);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $repeatType = $data['repeat_type'] ?? 'none';
        $repeatCount = max(1, (int) ($data['repeat_count'] ?? 1));
        $appendNumber = (bool) ($data['append_session_number'] ?? true);

        unset(
            $data['repeat_type'],
            $data['repeat_count'],
            $data['append_session_number']
        );

        $baseStart = Carbon::parse($data['start_time']);
        $baseEnd = Carbon::parse($data['end_time']);
        if ($baseEnd->lessThan($baseStart)) {
            $baseEnd->addDay();
        }

        $offsetMinutes = $baseStart->diffInMinutes($baseEnd);
        $durationHours = ScheduleResource::computeDurationHours($baseStart, $baseEnd);

        $occurrences = [];
        $activeYearEnd = $baseStart->copy()->endOfYear();
        $nextYearLimit = $baseStart->copy()->addYear();

        if ($repeatType === 'none') {
            $occurrences[] = [$baseStart->copy(), $baseEnd->copy()];
        } elseif ($repeatType === 'weekly_year') {
            $cursor = $baseStart->copy();
            while ($cursor->lte($activeYearEnd)) {
                $occurrences[] = [$cursor->copy(), $cursor->copy()->addMinutes($offsetMinutes)];
                $cursor->addWeek();
            }
        } elseif ($repeatType === 'weekly_next_year') {
            $cursor = $baseStart->copy();
            while ($cursor->lte($nextYearLimit)) {
                $occurrences[] = [$cursor->copy(), $cursor->copy()->addMinutes($offsetMinutes)];
                $cursor->addWeek();
            }
        } elseif ($repeatType === 'selapan_year') {
            $cursor = $baseStart->copy();
            while ($cursor->lte($activeYearEnd)) {
                $occurrences[] = [$cursor->copy(), $cursor->copy()->addMinutes($offsetMinutes)];
                $cursor->addDays(35);
            }
        } elseif ($repeatType === 'selapan_next_year') {
            $cursor = $baseStart->copy();
            while ($cursor->lte($nextYearLimit)) {
                $occurrences[] = [$cursor->copy(), $cursor->copy()->addMinutes($offsetMinutes)];
                $cursor->addDays(35);
            }
        } elseif ($repeatType === 'monthly_year') {
            $cursor = $baseStart->copy();
            while ($cursor->lte($activeYearEnd)) {
                $occurrences[] = [$cursor->copy(), $cursor->copy()->addMinutes($offsetMinutes)];
                $cursor->addMonthNoOverflow();
            }
        } elseif ($repeatType === 'monthly_next_year') {
            $cursor = $baseStart->copy();
            while ($cursor->lte($nextYearLimit)) {
                $occurrences[] = [$cursor->copy(), $cursor->copy()->addMinutes($offsetMinutes)];
                $cursor->addMonthNoOverflow();
            }
        } elseif ($repeatType === 'weekly_count') {
            for ($i = 0; $i < $repeatCount; $i++) {
                $start = $baseStart->copy()->addWeeks($i);
                $occurrences[] = [$start, $start->copy()->addMinutes($offsetMinutes)];
            }
        }

        $createdRecords = [];
        $total = count($occurrences);
        $baseTitle = (string) $data['title'];

        foreach ($occurrences as $index => [$occStart, $occEnd]) {
            $payload = $data;
            $payload['start_time'] = $occStart;
            $payload['end_time'] = $occEnd;
            $payload['duration_hours'] = $durationHours;

            if ($repeatType !== 'none' && $appendNumber && $total > 1) {
                $payload['title'] = $baseTitle . ' ke-' . ($index + 1);
            }

            $createdRecords[] = Schedule::create($payload);
        }

        $createdCount = count($createdRecords);

        Notification::make()
            ->title('Jadwal berhasil dibuat')
            ->body("Berhasil membuat {$createdCount} record / event jadwal.")
            ->success()
            ->send();

        return $createdRecords[0];
    }
}
