<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProjectResource\Pages;
use App\Filament\Resources\ProjectResource\RelationManagers;
use App\Models\Project;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    protected static ?string $navigationIcon = 'heroicon-o-briefcase';
    protected static ?string $navigationGroup = 'Relasi & Klien';
    protected static ?string $navigationLabel = 'Proyek & Penugasan';

    public static function shouldRegisterNavigation(): bool
    {
        $role = session('active_role', 'all');
        return in_array($role, ['all', 'manajer']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Proyek & Penugasan')
                    ->schema([
                        Forms\Components\Select::make('client_id')
                            ->relationship('client', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->label('Klien / Institusi Terkait'),
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('misal: Pengajaran Basis Data - Kelas TI A / Asesmen BNSP')
                            ->label('Nama Pekerjaan / Proyek'),
                        Forms\Components\Select::make('role_context')
                            ->options([
                                'dosen_kampus' => 'Dosen / Kampus',
                                'asesor' => 'Asesor LSP',
                                'trainer' => 'Trainer / Workshop',
                                'it_sysadmin' => 'Remote Sysadmin',
                                'web_dev' => 'Software / Web Development',
                            ])
                            ->required()
                            ->label('Peran / Bidang'),
                        Forms\Components\Select::make('status')
                            ->options([
                                'prospek' => 'Prospek / Penawaran',
                                'aktif' => 'Sedang Dikerjakan (Aktif)',
                                'on_hold' => 'Tertunda (On Hold)',
                                'selesai' => 'Selesai',
                            ])
                            ->default('aktif')
                            ->required()
                            ->label('Status Proyek'),
                    ])->columns(2),

                Forms\Components\Section::make('Finansial & Tenggat Waktu')
                    ->schema([
                        Forms\Components\TextInput::make('contract_value')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->label('Nilai Kontrak / Honor Disepakati'),
                        Forms\Components\DatePicker::make('start_date')
                            ->label('Tanggal Mulai'),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Tenggat Selesai (Deadline)'),
                        Forms\Components\Textarea::make('description')
                            ->nullable()
                            ->columnSpanFull()
                            ->label('Deskripsi / Cakupan Kerja'),
                    ])->columns(3),

                Forms\Components\Section::make('Generator Sesi Mingguan (Task & Schedule)')
                    ->description('Cocok untuk pengajaran mata kuliah (16x pertemuan mingguan) atau agenda rutin lain.')
                    ->hiddenOn('edit')
                    ->schema([
                        Forms\Components\Toggle::make('generate_sessions')
                            ->label('Generate Sesi Berulang Mingguan')
                            ->helperText('Membuat daftar Task (Tahap 1..N) mulai dari Tanggal Mulai proyek per pekan.')
                            ->default(false)
                            ->live()
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('session_activity_name')
                            ->label('Nama Kegiatan')
                            ->maxLength(255)
                            ->placeholder('misal: Pertemuan Distributed Database 1')
                            ->helperText('Akan menjadi "{Nama Kegiatan} ke-1" s.d. "ke-N". Kosongkan jika ingin memakai Nama Proyek.')
                            ->visible(fn(Get $get): bool => (bool) $get('generate_sessions'))
                            ->columnSpan(2),

                        Forms\Components\TextInput::make('sessions_count')
                            ->label('Jumlah Pertemuan')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(100)
                            ->default(16)
                            ->required(fn(Get $get): bool => (bool) $get('generate_sessions'))
                            ->visible(fn(Get $get): bool => (bool) $get('generate_sessions')),

                        Forms\Components\TimePicker::make('session_start_time')
                            ->label('Jam Mulai')
                            ->seconds(false)
                            ->default('08:00')
                            ->required(fn(Get $get): bool => (bool) $get('generate_sessions'))
                            ->visible(fn(Get $get): bool => (bool) $get('generate_sessions')),

                        Forms\Components\TimePicker::make('session_end_time')
                            ->label('Jam Selesai')
                            ->seconds(false)
                            ->default('09:00')
                            ->required(fn(Get $get): bool => (bool) $get('generate_sessions'))
                            ->visible(fn(Get $get): bool => (bool) $get('generate_sessions')),

                        Forms\Components\TextInput::make('session_location_name')
                            ->label('Tempat Pelaksanaan')
                            ->maxLength(255)
                            ->placeholder('misal: Lab Komputer 2 / Kampus Gedung B / Zoom Meeting')
                            ->visible(fn(Get $get): bool => (bool) $get('generate_sessions')),

                        Forms\Components\Toggle::make('sync_sessions_to_schedule')
                            ->label('Sekalian Masukkan ke Jadwal (Schedules)')
                            ->helperText('Otomatis membuat record Schedule tiap pertemuan sesuai jam mulai, selesai & tempat.')
                            ->default(true)
                            ->visible(fn(Get $get): bool => (bool) $get('generate_sessions'))
                            ->columnSpanFull(),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                return $query
                    ->leftJoin('clients', 'projects.client_id', '=', 'clients.id')
                    ->select('projects.*', 'clients.name as client_name');
            })
            ->columns([
                Tables\Columns\TextColumn::make('client.name')
                    ->label('Client')
                    ->placeholder('Tanpa Client')
                    ->searchable(query: function ($query, string $search) {
                        return $query->where('clients.name', 'like', "%{$search}%");
                    })
                    ->sortable(query: function ($query, string $direction) {
                        return $query->orderBy('clients.name', $direction);
                    }),
                Tables\Columns\TextColumn::make('title')
                    ->searchable(),
                Tables\Columns\TextColumn::make('role_context'),
                Tables\Columns\TextColumn::make('status'),
                Tables\Columns\TextColumn::make('contract_value')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('start_date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('due_date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\TasksRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProjects::route('/'),
            'create' => Pages\CreateProject::route('/create'),
            'edit' => Pages\EditProject::route('/{record}/edit'),
        ];
    }
}
