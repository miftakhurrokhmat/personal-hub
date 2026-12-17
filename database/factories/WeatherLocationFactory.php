<?php

namespace Database\Factories;

use App\Models\WeatherLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeatherLocation>
 */
class WeatherLocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $adm4 = sprintf(
            '%02d.%02d.%02d.%04d',
            fake()->numberBetween(11, 99),
            fake()->numberBetween(1, 99),
            fake()->numberBetween(1, 99),
            fake()->numberBetween(1001, 2099),
        );

        return [
            'label' => fake()->city(),
            'adm4_code' => $adm4,
            'bmkg_url' => "https://www.bmkg.go.id/cuaca/prakiraan-cuaca/{$adm4}",
            'province_name' => 'Daerah Istimewa Yogyakarta',
            'city_name' => 'Sleman',
            'district_name' => 'Tempel',
            'village_name' => 'Margorejo',
            'latitude' => -7.6609387,
            'longitude' => 110.3337794,
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'is_primary' => false,
            'sort_order' => 0,
            'sync_status' => WeatherLocation::SYNC_PENDING,
        ];
    }
}
