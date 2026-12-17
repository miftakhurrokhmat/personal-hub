<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Schedule extends Model
{
    public const STATUS_RENCANA = 'rencana';

    public const STATUS_TERLAKSANA = 'terlaksana';

    public const STATUS_BATAL = 'batal';

    protected $guarded = ['id'];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function weatherLocation(): BelongsTo
    {
        return $this->belongsTo(WeatherLocation::class);
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_RENCANA => 'Rencana',
            self::STATUS_TERLAKSANA => 'Terlaksana',
            self::STATUS_BATAL => 'Batal',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_TERLAKSANA => 'Terlaksana',
            self::STATUS_BATAL => 'Batal',
            default => 'Rencana',
        };
    }

    public function getCalendarTextColorHexAttribute(): ?string
    {
        return match ($this->status) {
            self::STATUS_TERLAKSANA => '#15803d',
            self::STATUS_BATAL => '#dc2626',
            default => null,
        };
    }
}
