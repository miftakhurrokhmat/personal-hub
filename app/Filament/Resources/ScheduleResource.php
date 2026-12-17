<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ScheduleResource\Pages;
use App\Models\Schedule;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ScheduleResource extends Resource
{
    protected static ?string $model = Schedule::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Aktivitas & Waktu';

    protected static ?string $navigationLabel = 'Jadwal & Agenda';

    public static function shouldRegisterNavigation(): bool
    {
        $role = session('active_role', 'all');

        return in_array($role, ['all', 'warga']);
    }

    public static function computeDurationHours(mixed $startTime, mixed $endTime): float
    {
        if (blank($startTime) || blank($endTime)) {
            return 0.0;
        }

        $start = Carbon::parse($startTime);
        $end = Carbon::parse($endTime);

        if ($end->lessThan($start)) {
            $end->addDay();
        }

        return round($start->diffInMinutes($end) / 60, 2);
    }

    public static function recalculateDuration(Forms\Get $get, Forms\Set $set): void
    {
        $start = $get('start_time');
        $end = $get('end_time');

        if (blank($start) || blank($end)) {
            return;
        }

        $set('duration_hours', static::computeDurationHours($start, $end));
    }

    /**
     * Menghapus akhiran sesi baik format lama (" - Pertemuan ke-16")
     * maupun format baru (" ke-16" / "- ke-16").
     */
    public static function extractBaseSessionTitle(string $title): string
    {
        $cleaned = preg_replace('/(?:\s*-\s*Pertemuan|\s*-)?\s*ke-\d+$/i', '', trim($title));

        return trim((string) $cleaned);
    }

    public static function isGeneratedSessionSchedule(Schedule $record): bool
    {
        return preg_match('/(?:\s*-\s*Pertemuan|\s*-)?\s*ke-\d+$/i', trim((string) $record->title)) === 1;
    }

    public static function syncSessionsFromEditedRecord(Schedule $record, Carbon $newStart, Carbon $newEnd, ?string $newLocation = null): int
    {
        if (! static::isGeneratedSessionSchedule($record)) {
            return 0;
        }

        $originalTitle = (string) ($record->getOriginal('title') ?: $record->title);
        $baseTitle = static::extractBaseSessionTitle($originalTitle);

        if ($baseTitle === '') {
            return 0;
        }

        $query = Schedule::query()
            ->where('id', '!=', $record->getKey())
            ->where(function ($q) use ($baseTitle) {
                $q->where('title', 'like', $baseTitle.' ke-%')
                    ->orWhere('title', 'like', $baseTitle.' - Pertemuan ke-%')
                    ->orWhere('title', 'like', $baseTitle.'- ke-%');
            });

        if (! empty($record->project_id)) {
            $query->where('project_id', $record->project_id);
        }

        $siblings = $query->get();
        $siblingDuration = static::computeDurationHours($newStart, $newEnd);

        foreach ($siblings as $sibling) {
            if (empty($sibling->start_time)) {
                continue;
            }

            $siblingDate = Carbon::parse($sibling->start_time)->startOfDay();

            $siblingStart = $siblingDate->copy()->setTime(
                $newStart->hour,
                $newStart->minute,
                $newStart->second
            );

            $siblingEnd = $siblingDate->copy()->setTime(
                $newEnd->hour,
                $newEnd->minute,
                $newEnd->second
            );

            if ($siblingEnd->lessThan($siblingStart)) {
                $siblingEnd->addDay();
            }

            $payload = [
                'start_time' => $siblingStart,
                'end_time' => $siblingEnd,
                'duration_hours' => $siblingDuration,
            ];

            if ($newLocation !== null) {
                $payload['location_name'] = $newLocation;
            }

            $sibling->update($payload);
        }

        return $siblings->count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Kategori & Konteks Kegiatan')
                    ->schema([
                        Forms\Components\Select::make('category')
                            ->options([
                                'pekerjaan' => '💼 Pekerjaan (Kampus / Asesor / IT / Training)',
                                'desa' => '🌾 Kegiatan Warga Desa (Rapat RT / Sambatan / Sosial)',
                                'keluarga' => '👨‍👩‍👧‍👦 Agenda Keluarga',
                                'pribadi' => '☕ Waktu Pribadi / Istirahat / Hobi',
                            ])
                            ->default('pekerjaan')
                            ->required()
                            ->live()
                            ->label('Kategori Agenda'),

                        Forms\Components\Select::make('status')
                            ->options([
                                Schedule::STATUS_RENCANA => '🗓️ Rencana',
                                Schedule::STATUS_TERLAKSANA => '✅ Terlaksana',
                                Schedule::STATUS_BATAL => '❌ Batal',
                            ])
                            ->default(Schedule::STATUS_RENCANA)
                            ->required()
                            ->label('Status Kegiatan'),

                        Forms\Components\Select::make('project_id')
                            ->relationship('project', 'title')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->label('Terkait Proyek / Pekerjaan')
                            ->visible(fn (Forms\Get $get) => $get('category') === 'pekerjaan')
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('misal: Rapat Senat Kampus / Kerja Bakti RT 02 / Antar Anak')
                            ->label('Nama Kegiatan')
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Waktu, Durasi & Lokasi')
                    ->schema([
                        Forms\Components\DateTimePicker::make('start_time')
                            ->required()
                            ->default(now())
                            ->live()
                            ->afterStateUpdated(fn ($state, Forms\Get $get, Forms\Set $set) => static::recalculateDuration($get, $set))
                            ->label('Waktu Mulai'),
                        Forms\Components\DateTimePicker::make('end_time')
                            ->required()
                            ->default(now()->addHour())
                            ->live()
                            ->afterStateUpdated(fn ($state, Forms\Get $get, Forms\Set $set) => static::recalculateDuration($get, $set))
                            ->label('Waktu Selesai'),
                        Forms\Components\TextInput::make('duration_hours')
                            ->numeric()
                            ->default(1.00)
                            ->readOnly()
                            ->dehydrated()
                            ->required()
                            ->suffix('Jam')
                            ->label('Estimasi Beban Waktu')
                            ->helperText('Otomatis dihitung dari selisih Waktu Mulai dan Waktu Selesai'),
                        Forms\Components\Select::make('city_id')
                            ->relationship('city', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->label('Kota / Kabupaten Lokasi'),
                        Forms\Components\Select::make('weather_location_id')
                            ->relationship('weatherLocation', 'label')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->label('Lokasi Cuaca BMKG (Opsional)')
                            ->helperText('Menampilkan prakiraan cuaca lokasi ini pada widget dashboard.'),
                        Forms\Components\TextInput::make('location_name')
                            ->nullable()
                            ->maxLength(255)
                            ->placeholder('misal: Balai RT 03 / Kampus Gedung B / Zoom Meeting')
                            ->label('Keterangan Tempat / Link'),

                        Forms\Components\Checkbox::make('apply_time_to_all_sessions')
                            ->label('Terapkan perubahan jam, durasi & tempat ke semua pertemuan di proyek/kelas yang sama')
                            ->helperText('Tanggal tiap pertemuan tetap dipertahankan; aman untuk format lama maupun baru.')
                            ->default(false)
                            ->visible(fn (?Schedule $record): bool => $record ? static::isGeneratedSessionSchedule($record) : false)
                            ->columnSpanFull(),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('start_time', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('start_time')
                    ->dateTime('d M Y H:i')
                    ->label('Waktu Mulai')
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_time')
                    ->dateTime('d M Y H:i')
                    ->label('Waktu Selesai')
                    ->default('-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->label('Kegiatan')
                    ->searchable(),
                Tables\Columns\BadgeColumn::make('category')
                    ->label('Kategori')
                    ->colors([
                        'primary' => 'pekerjaan',
                        'success' => 'desa',
                        'warning' => 'keluarga',
                        'gray' => 'pribadi',
                    ]),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        Schedule::STATUS_TERLAKSANA => 'Terlaksana',
                        Schedule::STATUS_BATAL => 'Batal',
                        default => 'Rencana',
                    })
                    ->colors([
                        'gray' => Schedule::STATUS_RENCANA,
                        'success' => Schedule::STATUS_TERLAKSANA,
                        'danger' => Schedule::STATUS_BATAL,
                    ])
                    ->sortable(),
                Tables\Columns\TextColumn::make('location_name')
                    ->label('Tempat')
                    ->default('-'),
                Tables\Columns\TextColumn::make('weatherLocation.label')
                    ->label('Lokasi Cuaca')
                    ->default('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('project.title')
                    ->label('Proyek Terkait')
                    ->default('-'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->options([
                        'pekerjaan' => 'Pekerjaan',
                        'desa' => 'Kegiatan Desa',
                        'keluarga' => 'Keluarga',
                        'pribadi' => 'Pribadi',
                    ])
                    ->label('Filter Kategori'),
                Tables\Filters\SelectFilter::make('status')
                    ->options(Schedule::statusOptions())
                    ->label('Filter Status'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->form(fn (Form $form): array => [
                        Forms\Components\TextInput::make('title')
                            ->label('Nama Kegiatan')
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->label('Status Kegiatan')
                            ->options([
                                Schedule::STATUS_RENCANA => '🗓️ Rencana',
                                Schedule::STATUS_TERLAKSANA => '✅ Terlaksana',
                                Schedule::STATUS_BATAL => '❌ Batal',
                            ])
                            ->required(),
                        Forms\Components\DateTimePicker::make('start_time')
                            ->label('Waktu Mulai')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn ($state, Forms\Get $get, Forms\Set $set) => static::recalculateDuration($get, $set)),
                        Forms\Components\DateTimePicker::make('end_time')
                            ->label('Waktu Selesai')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn ($state, Forms\Get $get, Forms\Set $set) => static::recalculateDuration($get, $set)),
                        Forms\Components\TextInput::make('duration_hours')
                            ->label('Estimasi Beban Waktu')
                            ->numeric()
                            ->readOnly()
                            ->dehydrated()
                            ->suffix('Jam')
                            ->helperText('Otomatis dihitung dari selisih Waktu Mulai dan Waktu Selesai'),
                        Forms\Components\TextInput::make('location_name')
                            ->label('Keterangan Tempat / Link')
                            ->nullable(),
                        Forms\Components\Checkbox::make('apply_time_to_all_sessions')
                            ->label('Terapkan perubahan jam, durasi & tempat ke semua pertemuan di proyek/kelas yang sama')
                            ->helperText('Tanggal tiap pertemuan tetap dipertahankan; aman untuk format lama maupun baru.')
                            ->default(false)
                            ->visible(fn (?Schedule $record): bool => $record ? static::isGeneratedSessionSchedule($record) : false),
                    ])
                    ->using(function (Schedule $record, array $data): Schedule {
                        $applyToAll = (bool) ($data['apply_time_to_all_sessions'] ?? false);
                        unset($data['apply_time_to_all_sessions']);

                        $newStart = Carbon::parse($data['start_time']);
                        $newEnd = Carbon::parse($data['end_time']);

                        if ($newEnd->lessThan($newStart)) {
                            $newEnd->addDay();
                        }

                        $data['duration_hours'] = static::computeDurationHours($newStart, $newEnd);

                        $record->update($data);

                        if ($applyToAll) {
                            $newLocation = array_key_exists('location_name', $data)
                                ? ($data['location_name'] !== null && trim((string) $data['location_name']) !== '' ? trim((string) $data['location_name']) : null)
                                : null;

                            $updatedCount = static::syncSessionsFromEditedRecord($record, $newStart, $newEnd, $newLocation);

                            Notification::make()
                                ->title('Pertemuan diperbarui')
                                ->body("Berhasil menyamakan data pada {$updatedCount} jadwal pertemuan lainnya.")
                                ->success()
                                ->send();
                        }

                        return $record;
                    }),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSchedules::route('/'),
            'create' => Pages\CreateSchedule::route('/create'),
            'edit' => Pages\EditSchedule::route('/{record}/edit'),
        ];
    }
}
