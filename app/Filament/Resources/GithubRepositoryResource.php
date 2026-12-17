<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GithubRepositoryResource\Pages;
use App\Models\GithubRepository;
use App\Services\GithubMonitorService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class GithubRepositoryResource extends Resource
{
    protected static ?string $model = GithubRepository::class;

    protected static ?string $navigationGroup = 'Pengembangan & GitHub';

    protected static ?string $navigationLabel = 'Manajemen Repository';

    protected static ?string $modelLabel = 'Repository GitHub';

    protected static ?string $pluralModelLabel = 'Repository GitHub';

    protected static ?string $navigationIcon = 'heroicon-o-code-bracket-square';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        $role = session('active_role', 'all');

        return in_array($role, ['all', 'developer'], true);
    }

    public static function canAccess(): bool
    {
        return static::shouldRegisterNavigation();
    }

    public static function syncFullNameAndUrl(Get $get, Set $set): void
    {
        $owner = trim((string) $get('owner'));
        $repoName = preg_replace('/\.git$/i', '', trim((string) $get('repo_name'))) ?? '';

        if ($owner !== '' && $repoName !== '') {
            $fullName = "{$owner}/{$repoName}";
            $set('full_name', $fullName);
            $set('html_url', "https://github.com/{$fullName}");

            if (blank($get('name'))) {
                $set('name', $repoName);
            }
        }
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identitas Repository GitHub')
                    ->description('Tempel URL GitHub atau slug owner/repo untuk mengisi data secara otomatis.')
                    ->schema([
                        Forms\Components\TextInput::make('repo_source_input')
                            ->label('URL atau Slug GitHub (Opsional)')
                            ->placeholder('contoh: https://github.com/laravel/laravel atau laravel/laravel')
                            ->dehydrated(false)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                if (blank($state)) {
                                    return;
                                }

                                $parsed = GithubRepository::parseOwnerAndRepo($state);
                                if ($parsed === null) {
                                    return;
                                }

                                $set('owner', $parsed['owner']);
                                $set('repo_name', $parsed['repo_name']);
                                $set('full_name', $parsed['full_name']);
                                $set('html_url', $parsed['html_url']);

                                if (blank($get('name'))) {
                                    $set('name', $parsed['repo_name']);
                                }
                            })
                            ->suffixAction(
                                Forms\Components\Actions\Action::make('fetchGithubMetadata')
                                    ->label('Cek GitHub')
                                    ->icon('heroicon-m-arrow-down-tray')
                                    ->action(function (Get $get, Set $set, ?GithubRepository $record): void {
                                        $source = (string) ($get('repo_source_input') ?: $get('full_name') ?: '');
                                        $parsed = GithubRepository::parseOwnerAndRepo($source);

                                        $owner = $parsed['owner'] ?? trim((string) $get('owner'));
                                        $repoName = $parsed['repo_name'] ?? trim((string) $get('repo_name'));

                                        if ($owner === '' || $repoName === '') {
                                            Notification::make()
                                                ->title('Owner & nama repository belum lengkap')
                                                ->warning()
                                                ->send();

                                            return;
                                        }

                                        $token = filled($get('access_token'))
                                            ? (string) $get('access_token')
                                            : ($record?->access_token ?: null);

                                        $result = app(GithubMonitorService::class)->fetchRepositoryMetadata($owner, $repoName, $token);

                                        if (! $result['ok'] || ! is_array($result['data'])) {
                                            Notification::make()
                                                ->title('Gagal mengambil metadata GitHub')
                                                ->body((string) ($result['error'] ?? 'Repository tidak ditemukan atau butuh token akses.'))
                                                ->danger()
                                                ->send();

                                            return;
                                        }

                                        $meta = $result['data'];
                                        $set('owner', $meta['owner']);
                                        $set('repo_name', $meta['repo_name']);
                                        $set('full_name', $meta['full_name']);
                                        $set('html_url', $meta['html_url']);
                                        $set('default_branch', $meta['default_branch']);
                                        $set('visibility', $meta['visibility']);

                                        if (blank($get('name'))) {
                                            $set('name', $meta['name']);
                                        }

                                        if (blank($get('notes')) && filled($meta['description'])) {
                                            $set('notes', $meta['description']);
                                        }

                                        Notification::make()
                                            ->title('Metadata repository berhasil diambil')
                                            ->body($meta['full_name'])
                                            ->success()
                                            ->send();
                                    })
                            )
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('owner')
                            ->label('Owner / Organisasi')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('misal: laravel')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => static::syncFullNameAndUrl($get, $set)),

                        Forms\Components\TextInput::make('repo_name')
                            ->label('Nama Repository (Slug)')
                            ->required()
                            ->maxLength(150)
                            ->placeholder('misal: personal-hub')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => static::syncFullNameAndUrl($get, $set)),

                        Forms\Components\TextInput::make('full_name')
                            ->label('Full Name (owner/repo)')
                            ->required()
                            ->readOnly()
                            ->dehydrated()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        Forms\Components\TextInput::make('name')
                            ->label('Nama Tampilan')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('misal: Personal Hub App'),

                        Forms\Components\TextInput::make('html_url')
                            ->label('URL Repository')
                            ->url()
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(2),

                        Forms\Components\TextInput::make('default_branch')
                            ->label('Default Branch')
                            ->default('main')
                            ->required()
                            ->maxLength(100),

                        Forms\Components\Select::make('visibility')
                            ->label('Visibilitas')
                            ->options(GithubRepository::visibilityOptions())
                            ->default('public')
                            ->required(),

                        Forms\Components\Select::make('category')
                            ->label('Kategori')
                            ->options(GithubRepository::categoryOptions())
                            ->default('aplikasi')
                            ->required(),
                    ])->columns(3),

                Forms\Components\Section::make('Relasi, Akses & Monitoring')
                    ->schema([
                        Forms\Components\Select::make('project_id')
                            ->label('Terkait Proyek (Opsional)')
                            ->relationship('project', 'title')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Forms\Components\Select::make('client_id')
                            ->label('Terkait Klien (Opsional)')
                            ->relationship('client', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Forms\Components\TextInput::make('access_token')
                            ->label('Personal Access Token / PAT (Opsional)')
                            ->password()
                            ->revealable()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(function (?GithubRepository $record): string {
                                if ($record && filled($record->access_token)) {
                                    return 'Token terenkripsi sudah tersimpan. Kosongkan jika tidak ingin mengubah.';
                                }

                                return 'Isi untuk repository private atau memakai token khusus. Jika kosong, memakai GITHUB_TOKEN global bila ada.';
                            }),

                        Forms\Components\Toggle::make('is_monitored')
                            ->label('Aktifkan Pemantauan')
                            ->helperText('Jika aktif, repository akan ikut disinkronkan pada Monitoring GitHub.')
                            ->default(true)
                            ->inline(false),

                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan / Deskripsi')
                            ->rows(3)
                            ->nullable()
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Repository')
                    ->searchable(['name', 'full_name', 'owner', 'repo_name'])
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (GithubRepository $record): string => $record->full_name),

                Tables\Columns\TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => GithubRepository::categoryOptions()[$state ?? ''] ?? ($state ?? '-'))
                    ->color('gray'),

                Tables\Columns\TextColumn::make('visibility')
                    ->label('Visibilitas')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => GithubRepository::visibilityOptions()[$state ?? ''] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        'private' => 'warning',
                        'internal' => 'info',
                        default => 'success',
                    }),

                Tables\Columns\TextColumn::make('primary_language')
                    ->label('Bahasa')
                    ->badge()
                    ->color('info')
                    ->default('-'),

                Tables\Columns\TextColumn::make('stars_count')
                    ->label('Stars')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('open_issues_count')
                    ->label('Issues')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('open_prs_count')
                    ->label('PR')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('ci_conclusion')
                    ->label('CI')
                    ->badge()
                    ->default('-')
                    ->color(fn (?string $state): string => match ($state) {
                        'success' => 'success',
                        'failure', 'timed_out' => 'danger',
                        'cancelled', 'skipped' => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('sync_status')
                    ->label('Status Sync')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => GithubRepository::syncStatusOptions()[$state ?? ''] ?? ($state ?? '-'))
                    ->color(fn (?string $state): string => match ($state) {
                        GithubRepository::SYNC_SUCCESS => 'success',
                        GithubRepository::SYNC_ERROR => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('last_synced_at')
                    ->label('Sync Terakhir')
                    ->since()
                    ->placeholder('Belum pernah')
                    ->sortable(),

                Tables\Columns\ToggleColumn::make('is_monitored')
                    ->label('Monitor'),

                Tables\Columns\TextColumn::make('project.title')
                    ->label('Proyek')
                    ->default('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_monitored')
                    ->label('Status Monitoring'),

                Tables\Filters\SelectFilter::make('visibility')
                    ->label('Visibilitas')
                    ->options(GithubRepository::visibilityOptions()),

                Tables\Filters\SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(GithubRepository::categoryOptions()),

                Tables\Filters\SelectFilter::make('sync_status')
                    ->label('Status Sync')
                    ->options(GithubRepository::syncStatusOptions()),

                Tables\Filters\SelectFilter::make('project_id')
                    ->label('Proyek')
                    ->relationship('project', 'title')
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\Action::make('syncNow')
                    ->label('Sync')
                    ->icon('heroicon-o-arrow-path')
                    ->color('primary')
                    ->action(function (GithubRepository $record): void {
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

                Tables\Actions\Action::make('openGithub')
                    ->label('GitHub')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (GithubRepository $record): string => $record->html_url, shouldOpenInNewTab: true),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('syncSelected')
                        ->label('Sync Terpilih')
                        ->icon('heroicon-o-arrow-path')
                        ->action(function (Collection $records): void {
                            $service = app(GithubMonitorService::class);
                            $success = 0;
                            $failed = 0;

                            foreach ($records as $record) {
                                $synced = $service->syncRepository($record);
                                if ($synced->sync_status === GithubRepository::SYNC_SUCCESS) {
                                    $success++;
                                } else {
                                    $failed++;
                                }
                            }

                            Notification::make()
                                ->title('Sinkronisasi massal selesai')
                                ->body("{$success} berhasil, {$failed} gagal.")
                                ->color($failed > 0 ? 'warning' : 'success')
                                ->send();
                        }),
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
            'index' => Pages\ListGithubRepositories::route('/'),
            'create' => Pages\CreateGithubRepository::route('/create'),
            'edit' => Pages\EditGithubRepository::route('/{record}/edit'),
        ];
    }
}
