<?php

namespace Database\Seeders;

use App\Models\WeatherLocation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class WeatherLocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        WeatherLocation::query()->truncate();
        Schema::enableForeignKeyConstraints();

        $locations = [
            [
                'label' => 'Rumah — Margorejo (Sleman)',
                'adm4_code' => '34.04.14.2006',
                'bmkg_url' => 'https://www.bmkg.go.id/cuaca/prakiraan-cuaca/34.04.14.2006',
                'muslimpro_url' => 'https://app.muslimpro.com/id/prayer-times/indonesia/waktu-sholat-tempel/2000248',
                'province_name' => 'Daerah Istimewa Yogyakarta',
                'city_name' => 'Sleman',
                'district_name' => 'Tempel',
                'village_name' => 'Margorejo',
                'latitude' => -7.6609387,
                'longitude' => 110.3337794,
                'timezone' => 'Asia/Jakarta',
                'is_active' => true,
                'is_primary' => true,
                'sort_order' => 1,
            ],
            [
                'label' => 'Kantor — Singopuran (Kartasura)',
                'adm4_code' => '33.11.12.2009',
                'bmkg_url' => 'https://www.bmkg.go.id/cuaca/prakiraan-cuaca/33.11.12.2009',
                'muslimpro_url' => 'https://app.muslimpro.com/id/prayer-times/indonesia/waktu-sholat-kartasura/2010985',
                'province_name' => 'Jawa Tengah',
                'city_name' => 'Sukoharjo',
                'district_name' => 'Kartasura',
                'village_name' => 'Singopuran',
                'latitude' => -7.5490229,
                'longitude' => 110.7490620,
                'timezone' => 'Asia/Jakarta',
                'is_active' => true,
                'is_primary' => false,
                'sort_order' => 2,
            ],
        ];

        foreach ($locations as $location) {
            WeatherLocation::updateOrCreate(
                ['adm4_code' => $location['adm4_code']],
                $location,
            );
        }
    }
}
