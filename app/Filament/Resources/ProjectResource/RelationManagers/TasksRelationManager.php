<?php

namespace App\Filament\Resources\ProjectResource\RelationManagers;

use App\Models\Schedule;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class TasksRelationManager extends RelationManager
{
    protected static string $relationship = 'tasks';
    protected static ?string $title = 'Tahapan & Daftar Tugas';

    public bool $shouldSyncSchedule = false;

    protected static function isGeneratedTask(?Model $record): bool
    {
        if (! $record) {
            return false;
        }

        $notes = trim((string) ($record->notes ?? ''));
        $title = trim((string) ($record->title ?? ''));

        return $notes === 'Tersinkron dengan Schedule'
            || preg_match('/\s-\sPertemuan ke-\d+$/i', $title) === 1;
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('order_column')
                    ->numeric()
                    ->default(1)
                    ->required()
                    ->label('Tahap Ke-')
                    ->helperText('Urutan langkah, misal: 1, 2, 3'),
                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->label('Nama Tugas / Milestone'),
                Forms\Components\Select::make('status')
                    ->options([
                        'todo' => 'To Do (Antrean)',
                        'in_progress' => 'Sedang Dikerjakan',
                        'review' => 'Review / Pengujian',
                        'done' => 'Selesai',
                    ])
                    ->default('todo')
                    ->required()
                    ->label('Status'),
                Forms\Components\DatePicker::make('due_date')
                    ->label('Target Selesai'),
                Forms\Components\Toggle::make('add_to_schedule')
                    ->label('Tambahkan ke Jadwal')
                    ->helperText('Otomatis buat entri Schedule (08:00–09:00, 1 jam) jika Target Selesai diisi')
                    ->default(false)
                    ->hidden(fn(?Model $record): bool => static::isGeneratedTask($record))
                    ->inline(false),
                Forms\Components\Textarea::make('notes')
                    ->nullable()
                    ->columnSpanFull()
                    ->label('Catatan Pengerjaan'),
            ])->columns(3);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('order_column', 'asc')
            ->columns([
                Tables\Columns\TextColumn::make('order_column')
                    ->label('Tahap')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->label('Tugas / Kegiatan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('source_type')
                    ->label('Sumber')
                    ->badge()
                    ->state(fn(Model $record): string => static::isGeneratedTask($record) ? 'Generated' : 'Manual')
                    ->color(fn(Model $record): string => static::isGeneratedTask($record) ? 'info' : 'gray'),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'gray' => 'todo',
                        'warning' => 'in_progress',
                        'info' => 'review',
                        'success' => 'done',
                    ]),
                Tables\Columns\TextColumn::make('due_date')
                    ->date()
                    ->label('Deadline'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Tugas')
                    ->mutateFormDataUsing(function (array $data): array {
                        $this->shouldSyncSchedule = (bool) ($data['add_to_schedule'] ?? false);
                        unset($data['add_to_schedule']);

                        return $data;
                    })
                    ->after(function (Model $record): void {
                        if (! $this->shouldSyncSchedule) {
                            return;
                        }

                        $project = $this->getOwnerRecord();

                        $startTime = null;
                        $endTime = null;

                        if (! empty($record->due_date)) {
                            $baseDate = Carbon::parse($record->due_date);
                            $startTime = $baseDate->copy()->setTime(8, 0, 0);
                            $endTime = $baseDate->copy()->setTime(9, 0, 0);
                        }

                        Schedule::create([
                            'project_id'     => $project?->getKey(),
                            'category'       => $project?->category ?? 'pekerjaan',
                            'title'          => $record->title,
                            'start_time'     => $startTime,
                            'end_time'       => $endTime,
                            'duration_hours' => 1,
                            'city_id'        => null,
                            'location_name'  => null,
                            'notes'          => 'Tersinkron dengan Task',
                        ]);

                        $this->shouldSyncSchedule = false;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        unset($data['add_to_schedule']);
                        return $data;
                    }),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
