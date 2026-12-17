<?php

namespace Tests\Feature;

use App\Filament\Resources\WeatherLocationResource;
use App\Filament\Resources\WeatherLocationResource\Pages\CreateWeatherLocation;
use App\Filament\Resources\WeatherLocationResource\Pages\EditWeatherLocation;
use App\Filament\Resources\WeatherLocationResource\Pages\ListWeatherLocations;
use App\Filament\Widgets\WeatherForecastWidget;
use App\Models\User;
use App\Models\WeatherForecast;
use App\Models\WeatherLocation;
use App\Services\BmkgWeatherService;
use App\Services\PrayerTimeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class WeatherLocationFeatureTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Susun payload BMKG tiruan dengan 3 slot prakiraan dan struktur cuaca bertingkat.
     *
     * @return array<string, mixed>
     */
    protected function fakeBmkgPayload(): array
    {
        $entries = [];

        foreach ([2, 5, 8] as $index => $offsetHours) {
            $local = Carbon::now()->addHours($offsetHours)->startOfHour();
            $utc = $local->copy()->utc();

            $entries[] = [
                'datetime' => $utc->format('Y-m-d\TH:i:s\Z'),
                't' => 24 + $index,
                'tcc' => 90,
                'weather' => 3,
                'weather_desc' => 'Berawan',
                'weather_desc_en' => 'Mostly Cloudy',
                'wd_deg' => 288,
                'wd' => 'W',
                'wd_to' => 'E',
                'ws' => 1.3,
                'hu' => 93,
                'vs' => 9000,
                'vs_text' => '9 km',
                'analysis_date' => $utc->format('Y-m-d\TH:i:s'),
                'image' => 'https://api-apps.bmkg.go.id/storage/icon/cuaca/berawan-pm.svg',
                'utc_datetime' => $utc->format('Y-m-d H:i:s'),
                'local_datetime' => $local->format('Y-m-d H:i:s'),
            ];
        }

        return [
            'lokasi' => [
                'adm1' => '34',
                'adm2' => '34.04',
                'adm3' => '34.04.14',
                'adm4' => '34.04.14.2006',
                'provinsi' => 'Daerah Istimewa Yogyakarta',
                'kotkab' => 'Sleman',
                'kecamatan' => 'Tempel',
                'desa' => 'Margorejo',
                'lon' => 110.3337793792,
                'lat' => -7.6609386858,
                'timezone' => 'Asia/Jakarta',
            ],
            'data' => [
                [
                    'lokasi' => [
                        'adm4' => '34.04.14.2006',
                        'provinsi' => 'Daerah Istimewa Yogyakarta',
                        'kotkab' => 'Sleman',
                        'kecamatan' => 'Tempel',
                        'desa' => 'Margorejo',
                        'lon' => 110.3337793792,
                        'lat' => -7.6609386858,
                        'timezone' => '+0700',
                        'type' => 'adm4',
                    ],
                    'cuaca' => [
                        [$entries[0]],
                        [$entries[1], $entries[2]],
                    ],
                ],
            ],
        ];
    }

    public function test_it_parses_bmkg_urls_and_adm4_codes(): void
    {
        $this->assertSame(
            '34.04.14.2006',
            WeatherLocation::parseAdm4Code('https://www.bmkg.go.id/cuaca/prakiraan-cuaca/34.04.14.2006'),
        );
        $this->assertSame('33.11.12.2009', WeatherLocation::parseAdm4Code('33.11.12.2009'));
        $this->assertNull(WeatherLocation::parseAdm4Code('https://www.bmkg.go.id/cuaca/prakiraan-cuaca'));
        $this->assertNull(WeatherLocation::parseAdm4Code(''));
    }

    public function test_bmkg_weather_service_syncs_forecasts_and_area_metadata(): void
    {
        $location = WeatherLocation::factory()->create([
            'label' => 'Rumah — Margorejo',
            'adm4_code' => '34.04.14.2006',
            'sync_status' => WeatherLocation::SYNC_PENDING,
        ]);

        Http::fake([
            'https://api.bmkg.go.id/publik/prakiraan-cuaca*' => Http::response($this->fakeBmkgPayload(), 200),
        ]);

        $synced = app(BmkgWeatherService::class)->syncLocation($location);

        $this->assertSame(WeatherLocation::SYNC_SUCCESS, $synced->sync_status);
        $this->assertNull($synced->last_sync_error);
        $this->assertNotNull($synced->last_synced_at);
        $this->assertSame('Daerah Istimewa Yogyakarta', $synced->province_name);
        $this->assertSame('Sleman', $synced->city_name);
        $this->assertSame('Tempel', $synced->district_name);
        $this->assertSame('Margorejo', $synced->village_name);
        $this->assertSame('Asia/Jakarta', $synced->timezone);

        $forecasts = WeatherForecast::query()
            ->where('weather_location_id', $synced->getKey())
            ->orderBy('forecast_at')
            ->get();

        $this->assertCount(3, $forecasts);
        $this->assertSame('Berawan', $forecasts->first()->weather_desc);
        $this->assertSame(24, (int) $forecasts->first()->temperature);
        $this->assertSame(93, $forecasts->first()->humidity);
        $this->assertSame(9000, $forecasts->first()->visibility_meters);
        $this->assertNotNull($forecasts->first()->icon_url);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'adm4=34.04.14.2006'));
    }

    public function test_bmkg_weather_service_records_error_when_api_fails(): void
    {
        $location = WeatherLocation::factory()->create([
            'label' => 'Kantor — Singopuran',
            'adm4_code' => '33.11.12.2009',
        ]);

        Http::fake([
            'https://api.bmkg.go.id/publik/prakiraan-cuaca*' => Http::response([
                'message' => 'Internal Server Error',
            ], 500),
        ]);

        $synced = app(BmkgWeatherService::class)->syncLocation($location);

        $this->assertSame(WeatherLocation::SYNC_ERROR, $synced->sync_status);
        $this->assertSame('HTTP 500: Internal Server Error', $synced->last_sync_error);
        $this->assertNotNull($synced->last_synced_at);
        $this->assertSame(0, WeatherForecast::query()->where('weather_location_id', $synced->getKey())->count());
    }

    public function test_artisan_weather_sync_command_syncs_active_locations(): void
    {
        WeatherLocation::factory()->create([
            'label' => 'Rumah — Margorejo',
            'adm4_code' => '34.04.14.2006',
            'is_active' => true,
        ]);

        WeatherLocation::factory()->create([
            'label' => 'Arsip — Nonaktif',
            'adm4_code' => '33.11.12.2009',
            'is_active' => false,
        ]);

        Http::fake([
            'https://api.bmkg.go.id/publik/prakiraan-cuaca*' => Http::response($this->fakeBmkgPayload(), 200),
        ]);

        $this->artisan('weather:sync')
            ->expectsOutputToContain('1 berhasil, 0 gagal dari 1 lokasi aktif')
            ->assertExitCode(0);

        $this->assertDatabaseHas('weather_locations', [
            'adm4_code' => '34.04.14.2006',
            'sync_status' => WeatherLocation::SYNC_SUCCESS,
        ]);

        $this->assertDatabaseHas('weather_locations', [
            'adm4_code' => '33.11.12.2009',
            'sync_status' => WeatherLocation::SYNC_PENDING,
        ]);
    }

    public function test_role_visibility_is_restricted_to_master_and_developer(): void
    {
        session(['active_role' => 'all']);
        $this->assertTrue(WeatherLocationResource::shouldRegisterNavigation());

        session(['active_role' => 'developer']);
        $this->assertTrue(WeatherLocationResource::shouldRegisterNavigation());

        session(['active_role' => 'warga']);
        $this->assertFalse(WeatherLocationResource::shouldRegisterNavigation());

        session(['active_role' => 'manajer']);
        $this->assertFalse(WeatherLocationResource::shouldRegisterNavigation());
    }

    public function test_filament_crud_for_weather_locations_works(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        session(['active_role' => 'all']);

        Livewire::test(CreateWeatherLocation::class)
            ->fillForm([
                'label' => 'Rumah — Margorejo',
                'adm4_code' => '34.04.14.2006',
                'timezone' => 'Asia/Jakarta',
                'province_name' => 'Daerah Istimewa Yogyakarta',
                'city_name' => 'Sleman',
                'district_name' => 'Tempel',
                'village_name' => 'Margorejo',
                'latitude' => -7.6609387,
                'longitude' => 110.3337794,
                'is_active' => true,
                'is_primary' => true,
                'sort_order' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $location = WeatherLocation::query()->where('adm4_code', '34.04.14.2006')->firstOrFail();
        $this->assertSame('Rumah — Margorejo', $location->label);
        $this->assertTrue($location->is_primary);
        $this->assertSame('https://www.bmkg.go.id/cuaca/prakiraan-cuaca/34.04.14.2006', $location->bmkg_url);

        Livewire::test(ListWeatherLocations::class)
            ->assertCanSeeTableRecords([$location]);

        Livewire::test(EditWeatherLocation::class, ['record' => $location->getRouteKey()])
            ->fillForm([
                'label' => 'Rumah Utama Margorejo',
                'sort_order' => 3,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('weather_locations', [
            'id' => $location->id,
            'label' => 'Rumah Utama Margorejo',
            'sort_order' => 3,
        ]);

        Livewire::test(ListWeatherLocations::class)
            ->callTableAction('delete', $location);

        $this->assertDatabaseMissing('weather_locations', ['id' => $location->id]);
    }

    public function test_weather_forecast_widget_shows_all_active_locations_side_by_side_and_syncs_them(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        session(['active_role' => 'warga']);

        $location = WeatherLocation::factory()->create([
            'label' => 'Rumah Margorejo',
            'adm4_code' => '34.04.14.2006',
            'is_active' => true,
            'is_primary' => true,
        ]);

        WeatherLocation::factory()->create([
            'label' => 'Rumah Singopuran',
            'adm4_code' => '33.11.12.2009',
            'is_active' => true,
            'is_primary' => false,
            'sort_order' => 2,
        ]);

        WeatherLocation::factory()->create([
            'label' => 'Lokasi Nonaktif',
            'adm4_code' => '33.11.12.2010',
            'is_active' => false,
        ]);

        WeatherForecast::create([
            'weather_location_id' => $location->id,
            'forecast_at' => Carbon::now()->addHours(3),
            'temperature' => 27,
            'humidity' => 80,
            'weather_desc' => 'Cerah Berawan',
            'wind_speed' => 5.0,
        ]);

        Http::fake([
            'https://api.bmkg.go.id/publik/prakiraan-cuaca*' => Http::response($this->fakeBmkgPayload(), 200),
        ]);

        Livewire::test(WeatherForecastWidget::class)
            ->assertSee('Rumah Margorejo')
            ->assertSee('Rumah Singopuran')
            ->assertDontSee('Lokasi Nonaktif')
            ->assertSee('md:grid-cols-2')
            ->assertSee('Cerah Berawan')
            ->assertSee('Jadwal Adzan & Sholat')
            ->call('syncNow')
            ->assertSee('Berawan');

        $syncedLocation = WeatherLocation::find($location->id);

        $this->assertSame(WeatherLocation::SYNC_SUCCESS, $syncedLocation->sync_status);
        $this->assertSame('Sleman', $syncedLocation->city_name);
        $this->assertGreaterThanOrEqual(
            3,
            WeatherForecast::query()->where('weather_location_id', $location->id)->count(),
        );
    }

    public function test_prayer_times_are_calculated_from_weather_location_coordinates(): void
    {
        $location = WeatherLocation::factory()->create([
            'label' => 'Rumah Margorejo',
            'latitude' => -7.6609387,
            'longitude' => 110.3337794,
            'timezone' => 'Asia/Jakarta',
        ]);

        $times = app(PrayerTimeService::class)->calculate(
            $location,
            Carbon::create(2026, 12, 18, 12, 0, 0, 'Asia/Jakarta'),
        );

        $this->assertSame([
            'imsak' => '03:44',
            'subuh' => '03:54',
            'terbit' => '05:18',
            'dzuhur' => '11:39',
            'ashar' => '15:06',
            'maghrib' => '17:52',
            'isya' => '19:07',
        ], $times);

        foreach (['imsak', 'subuh', 'terbit', 'dzuhur', 'ashar', 'maghrib', 'isya'] as $name) {
            $this->assertMatchesRegularExpression('/^\d{2}:\d{2}$/', $times[$name]);
        }

        $this->assertTrue(strtotime($times['subuh']) < strtotime($times['terbit']));
        $this->assertTrue(strtotime($times['terbit']) < strtotime($times['dzuhur']));
        $this->assertTrue(strtotime($times['dzuhur']) < strtotime($times['ashar']));
        $this->assertTrue(strtotime($times['ashar']) < strtotime($times['maghrib']));
        $this->assertTrue(strtotime($times['maghrib']) < strtotime($times['isya']));
    }

    public function test_prayer_times_are_fetched_from_muslimpro_location_url(): void
    {
        $location = WeatherLocation::factory()->create([
            'muslimpro_url' => 'https://app.muslimpro.com/id/prayer-times/indonesia/waktu-sholat-tempel/2000248',
        ]);

        Http::fake([
            '*' => Http::response(<<<'HTML'
<script type="application/ld+json">
{"@type":"ItemList","itemListElement":[
{"@type":"Event","name":"Imsak","startDate":"2026-12-18T03:44:00+07:00"},
{"@type":"Event","name":"Fajr","startDate":"2026-12-18T03:54:00+07:00"},
{"@type":"Event","name":"Sunrise","startDate":"2026-12-18T05:14:00+07:00"},
{"@type":"Event","name":"Zuhr","startDate":"2026-12-18T11:38:00+07:00"},
{"@type":"Event","name":"Asr","startDate":"2026-12-18T15:05:00+07:00"},
{"@type":"Event","name":"Maghrib","startDate":"2026-12-18T17:56:00+07:00"},
{"@type":"Event","name":"Isha","startDate":"2026-12-18T19:12:00+07:00"}
]}
</script>
HTML, 200),
        ]);

        $times = app(PrayerTimeService::class)->calculate(
            $location,
            Carbon::create(2026, 12, 18, 12, 0, 0, 'Asia/Jakarta'),
        );

        $this->assertSame('03:44', $times['imsak']);
        $this->assertSame('03:54', $times['subuh']);
        $this->assertSame('05:14', $times['terbit']);
        $this->assertSame('11:38', $times['dzuhur']);
        $this->assertSame('15:05', $times['ashar']);
        $this->assertSame('17:56', $times['maghrib']);
        $this->assertSame('19:12', $times['isya']);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'waktu-sholat-tempel/2000248'));
    }
}
