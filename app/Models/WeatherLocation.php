<?php

namespace App\Models;

use Database\Factories\WeatherLocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeatherLocation extends Model
{
    /** @use HasFactory<WeatherLocationFactory> */
    use HasFactory;

    public const SYNC_PENDING = 'pending';

    public const SYNC_SUCCESS = 'success';

    public const SYNC_ERROR = 'error';

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
            'last_synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (WeatherLocation $location): void {
            $location->adm4_code = trim((string) $location->adm4_code);

            if ($location->adm4_code !== '' && blank($location->bmkg_url)) {
                $location->bmkg_url = "https://www.bmkg.go.id/cuaca/prakiraan-cuaca/{$location->adm4_code}";
            }

            if ($location->is_primary) {
                static::query()
                    ->when($location->exists, fn ($q) => $q->where('id', '!=', $location->id))
                    ->update(['is_primary' => false]);
            }
        });
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function forecasts(): HasMany
    {
        return $this->hasMany(WeatherForecast::class)->orderBy('forecast_at');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    /**
     * Parse BMKG ADM4 code from either a BMKG URL or raw code string.
     */
    public static function parseAdm4Code(string $input): ?string
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/(\d{2}\.\d{2}\.\d{2}\.\d{4})/', $trimmed, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    public static function syncStatusOptions(): array
    {
        return [
            self::SYNC_PENDING => 'Belum Disinkronkan',
            self::SYNC_SUCCESS => 'Tersinkron',
            self::SYNC_ERROR => 'Gagal Sinkron',
        ];
    }

    public function getAreaSummaryAttribute(): string
    {
        $parts = array_filter([
            $this->village_name,
            $this->district_name ? "Kec. {$this->district_name}" : null,
            $this->city_name,
            $this->province_name,
        ]);

        return ! empty($parts) ? implode(', ', $parts) : $this->adm4_code;
    }
}
