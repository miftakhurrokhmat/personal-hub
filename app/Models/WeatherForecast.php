<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeatherForecast extends Model
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'forecast_at' => 'datetime',
            'utc_at' => 'datetime',
            'analysis_date' => 'datetime',
            'temperature' => 'float',
            'humidity' => 'integer',
            'cloud_cover' => 'integer',
            'weather_code' => 'integer',
            'wind_speed' => 'float',
            'wind_direction_deg' => 'integer',
            'visibility_meters' => 'integer',
        ];
    }

    public function weatherLocation(): BelongsTo
    {
        return $this->belongsTo(WeatherLocation::class);
    }
}
