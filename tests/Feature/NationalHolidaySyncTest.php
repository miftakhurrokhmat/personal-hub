<?php

namespace Tests\Feature;

use App\Filament\Widgets\MonthCalendarWidget;
use App\Models\Schedule;
use App\Services\NationalHolidayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class NationalHolidaySyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_syncs_national_holidays_to_schedules(): void
    {
        Http::fake([
            'https://api-harilibur.vercel.app/api' => Http::response([
                [
                    'holiday_date' => '2026-01-01',
                    'holiday_name' => 'Tahun Baru Masehi',
                    'is_national_holiday' => true,
                ],
                [
                    'holiday_date' => '2026-01-17',
                    'holiday_name' => 'Hari Siwa Ratri',
                    'is_national_holiday' => false,
                ],
                [
                    'holiday_date' => '2026-12-25',
                    'holiday_name' => 'Hari Raya Natal',
                    'is_national_holiday' => true,
                ],
            ], 200),
        ]);

        $result = app(NationalHolidayService::class)->syncYear(2026);

        $this->assertTrue($result['success']);
        $this->assertSame(2, $result['created']);
        $this->assertDatabaseCount('schedules', 2);
        $this->assertDatabaseHas('schedules', [
            'title' => 'Tahun Baru Masehi',
            'category' => 'pribadi',
            'location_name' => NationalHolidayService::SOURCE_LOCATION,
        ]);
        $this->assertDatabaseMissing('schedules', [
            'title' => 'Hari Siwa Ratri',
        ]);

        $result = app(NationalHolidayService::class)->syncYear(2026);

        $this->assertTrue($result['success']);
        $this->assertSame(2, $result['removed']);
        $this->assertSame(2, $result['created']);
        $this->assertSame(2, Schedule::query()->count());
    }

    public function test_calendar_widget_sync_action_inserts_holidays(): void
    {
        Http::fake([
            'https://api-harilibur.vercel.app/api' => Http::response([
                ['holiday_date' => '2026-08-17', 'holiday_name' => 'Hari Kemerdekaan RI', 'is_national_holiday' => true],
            ], 200),
        ]);

        Livewire::test(MonthCalendarWidget::class)
            ->set('currentDate', '2026-08-01')
            ->set('activeCategories', ['pekerjaan'])
            ->call('syncNationalHolidays')
            ->assertSet('activeCategories', ['pekerjaan', 'pribadi']);

        $this->assertDatabaseHas('schedules', [
            'title' => 'Hari Kemerdekaan RI',
            'category' => 'pribadi',
            'location_name' => NationalHolidayService::SOURCE_LOCATION,
        ]);
    }
}
