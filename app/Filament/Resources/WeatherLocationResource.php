<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WeatherLocationResource\Pages;
use App\Models\WeatherLocation;
use App\Services\BmkgWeatherService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class WeatherLocationResource extends Resource
{
    protected static ?string $model = WeatherLocation::class;

    protected static ?string $navigationGroup = 'Aktivitas & Waktu';

    protected static ?string $navigationLabel = 'Lokasi Cuaca BMKG';

    protected static ?string $modelLabel = 'Lokasi Cuaca';

    protected static ?string $pluralModelLabel = 'Lokasi Cuaca';

    protected static ?string $navigationIcon = 'heroicon-o-cloud';

    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        $role = session('active_role', 'all');

        return in_array($role, ['all', 'developer'], true);
    }

    public static function canAccess(): bool
    {
        return static::shouldRegisterNavigation();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identitas Lokasi BMKG')
                    ->description('Tempel URL prakiraan BMKG atau kode ADM4 wilayah untuk mengisi data secara otomatis.')
                    ->schema([
                        Forms\Components\TextInput::make('adm4_source_input')
                            ->label('URL atau Kode ADM4 BMKG (Opsional)')
                            ->placeholder('contoh: https://www.bmkg.go.id/cuaca/prakiraan-cuaca/34.04.14.2006')
                            ->dehydrated(false)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                $code = WeatherLocation::parseAdm4Code((string) $state);

                                if ($code === null) {
                                    return;
                                }

                                $set('adm4_code', $code);
                                $set('bmkg_url', "https://www.bmkg.go.id/cuaca/prakiraan-cuaca/{$code}");
                            })
                            ->suffixAction(
                                Forms\Components\Actions\Action::make('fetchBmkgMetadata')
                                    ->label('Cek BMKG')
                                    ->icon('heroicon-m-arrow-down-tray')
                                    ->action(function (Get $get, Set $set): void {
                                        $source = (string) ($get('adm4_source_input') ?: $get('adm4_code') ?: '');
                                        $code = WeatherLocation::parseAdm4Code($source);

                                        if ($code === null) {
                                            Notification::make()
                                                ->title('Kode ADM4 belum valid')
                                                ->body('Gunakan URL BMKG atau kode desa/kelurahan berformat 34.04.14.2006.')
                                                ->warning()
                                                ->send();

                                            return;
                                        }

                                        $result = app(BmkgWeatherService::class)->fetchForecasts($code);
                                        $payload = is_array($result['data']) ? $result['data'] : [];
                                        $area = is_array($payload['lokasi'] ?? null) ? $payload['lokasi'] : null;

                                        if (! $result['ok'] || $area === null) {
                                            Notification::make()
                                                ->title('Gagal mengambil metadata BMKG')
                                                ->body((string) ($result['error'] ?? 'Wilayah tidak ditemukan pada API BMKG.'))
                                                ->danger()
                                                ->send();

                                            return;
                                        }

                                        $set('adm4_code', $code);
                                        $set('bmkg_url', "https://www.bmkg.go.id/cuaca/prakiraan-cuaca/{$code}");
                                        $set('province_name', $area['provinsi'] ?? null);
                                        $set('city_name', $area['kotkab'] ?? null);
                                        $set('district_name', $area['kecamatan'] ?? null);
                                        $set('village_name', $area['desa'] ?? null);

                                        if (filled($area['lat'])) {
                                            $set('latitude', $area['lat']);
                                        }

                                        if (filled($area['lon'])) {
                                            $set('longitude', $area['lon']);
                                        }

                                        Notification::make()
                                            ->title('Metadata wilayah BMKG berhasil diambil')
                                            ->body(trim(implode(', ', array_filter([
                                                $area['desa'] ?? null,
                                                $area['kecamatan'] ? "Kec. {$area['kecamatan']}" : null,
                                                $area['kotkab'] ?? null,
                                            ]))))
                                            ->success()
                                            ->send();
                                    })
                            )
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('label')
                            ->label('Label Lokasi')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('misal: Rumah — Margorejo (Sleman)'),

                        Forms\Components\TextInput::make('adm4_code')
                            ->label('Kode ADM4 BMKG')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(20)
                            ->placeholder('misal: 34.04.14.2006')
                            ->helperText('Kode desa/kelurahan BMKG, dapat diambil dari URL prakiraan cuaca.'),

                        Forms\Components\Select::make('city_id')
                            ->label('Kota / Kabupaten (Master Wilayah)')
                            ->relationship('city', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Forms\Components\TextInput::make('bmkg_url')
                            ->label('URL Prakiraan BMKG')
                            ->url()
                            ->nullable()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('muslimpro_url')
                            ->label('URL Jadwal Sholat Muslim Pro')
                            ->placeholder('https://app.muslimpro.com/id/prayer-times/indonesia/waktu-sholat-tempel/2000248')
                            ->url()
                            ->nullable()
                            ->helperText('Waktu diambil dari lokasi wilayah yang dipilih dan dicache 12 jam.'),

                        Forms\Components\TextInput::make('timezone')
                            ->label('Zona Waktu')
                            ->default('Asia/Jakarta')
                            ->required()
                            ->maxLength(50),
                    ])->columns(2),

                Forms\Components\Section::make('Wilayah Administratif')
                    ->description('Data wilayah hasil pengambilan metadata BMKG. Dapat diisi manual bila diperlukan.')
                    ->schema([
                        Forms\Components\TextInput::make('province_name')
                            ->label('Provinsi')
                            ->nullable()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('city_name')
                            ->label('Kota / Kabupaten (BMKG)')
                            ->nullable()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('district_name')
                            ->label('Kecamatan')
                            ->nullable()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('village_name')
                            ->label('Desa / Kelurahan')
                            ->nullable()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('latitude')
                            ->label('Latitude')
                            ->numeric()
                            ->step(0.0000001)
                            ->nullable(),

                        Forms\Components\TextInput::make('longitude')
                            ->label('Longitude')
                            ->numeric()
                            ->step(0.0000001)
                            ->nullable(),
                    ])->columns(2),

                Forms\Components\Section::make('Status & Prioritas Dashboard')
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktif')
                            ->helperText('Lokasi aktif ikut disinkronkan dan dapat tampil pada widget dashboard.')
                            ->default(true)
                            ->inline(false),

                        Forms\Components\Toggle::make('is_primary')
                            ->label('Lokasi Utama')
                            ->helperText('Hanya satu lokasi utama. Mengaktifkan ini akan mematikan lokasi utama lainnya.')
                            ->default(false)
                            ->inline(false),

                        Forms\Components\TextInput::make('sort_order')
                            ->label('Urutan Tampil')
                            ->numeric()
                            ->default(0)
                            ->helperText('Semakin kecil nilainya, semakin awal ditampilkan.'),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('label')
                    ->label('Lokasi')
                    ->searchable(['label', 'adm4_code', 'city_name', 'village_name'])
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (WeatherLocation $record): string => $record->getAreaSummaryAttribute()),

                Tables\Columns\TextColumn::make('adm4_code')
                    ->label('ADM4')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('city.name')
                    ->label('Kota / Kabupaten')
                    ->default('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('sync_status')
                    ->label('Status Sync')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => WeatherLocation::syncStatusOptions()[$state ?? ''] ?? ($state ?? '-'))
                    ->color(fn (?string $state): string => match ($state) {
                        WeatherLocation::SYNC_SUCCESS => 'success',
                        WeatherLocation::SYNC_ERROR => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('last_synced_at')
                    ->label('Sync Terakhir')
                    ->since()
                    ->placeholder('Belum pernah')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_primary')
                    ->label('Utama')
                    ->boolean(),

                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Aktif'),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('last_sync_error')
                    ->label('Error Sync')
                    ->limit(60)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status Aktif'),

                Tables\Filters\TernaryFilter::make('is_primary')
                    ->label('Lokasi Utama'),

                Tables\Filters\SelectFilter::make('sync_status')
                    ->label('Status Sync')
                    ->options(WeatherLocation::syncStatusOptions()),
            ])
            ->actions([
                Tables\Actions\Action::make('syncNow')
                    ->label('Sync')
                    ->icon('heroicon-o-arrow-path')
                    ->color('primary')
                    ->action(function (WeatherLocation $record): void {
                        $synced = app(BmkgWeatherService::class)->syncLocation($record);

                        if ($synced->sync_status === WeatherLocation::SYNC_SUCCESS) {
                            Notification::make()
                                ->title("Sinkronisasi cuaca {$synced->label} berhasil")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title("Sinkronisasi cuaca {$synced->label} gagal")
                                ->body((string) $synced->last_sync_error)
                                ->danger()
                                ->send();
                        }
                    }),

                Tables\Actions\Action::make('openBmkg')
                    ->label('BMKG')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (WeatherLocation $record): string => (string) $record->bmkg_url, shouldOpenInNewTab: true)
                    ->visible(fn (WeatherLocation $record): bool => filled($record->bmkg_url)),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('syncSelected')
                        ->label('Sync Terpilih')
                        ->icon('heroicon-o-arrow-path')
                        ->action(function (Collection $records): void {
                            $service = app(BmkgWeatherService::class);
                            $success = 0;
                            $failed = 0;

                            foreach ($records as $record) {
                                $synced = $service->syncLocation($record);

                                if ($synced->sync_status === WeatherLocation::SYNC_SUCCESS) {
                                    $success++;
                                } else {
                                    $failed++;
                                }
                            }

                            Notification::make()
                                ->title('Sinkronisasi cuaca massal selesai')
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
            'index' => Pages\ListWeatherLocations::route('/'),
            'create' => Pages\CreateWeatherLocation::route('/create'),
            'edit' => Pages\EditWeatherLocation::route('/{record}/edit'),
        ];
    }
}
