<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusRoute extends Model
{
    use HasFactory;

    protected $table = 'bus_routes';

    protected $fillable = [
        'from_city_id',
        'to_city_id',
        'distance_km',
        'duration_minutes',
        'one_way_price',
        'round_trip_discount',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'distance_km' => 'integer',
            'duration_minutes' => 'integer',
            'one_way_price' => 'decimal:2',
            'round_trip_discount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function fromCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'from_city_id');
    }

    public function toCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'to_city_id');
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class, 'bus_route_id');
    }

    public function formattedDuration(): string
    {
        return self::formatMinutes((int) $this->duration_minutes);
    }

    public static function formatMinutes(int $totalMinutes): string
    {
        $hours = intdiv($totalMinutes, 60);
        $mins = $totalMinutes % 60;

        if (app()->getLocale() === 'en') {
            if ($hours === 0) {
                return "{$mins} min";
            }

            if ($mins === 0) {
                return $hours === 1 ? '1 hr' : "{$hours} hrs";
            }

            return "{$hours}h {$mins}m";
        }

        if ($hours === 0) {
            return "{$mins} دقيقة";
        }

        $hourLabel = match ($hours) {
            1 => 'ساعة',
            2 => 'ساعتين',
            default => "{$hours} ساعات",
        };

        if ($mins === 0) {
            return $hourLabel;
        }

        if ($mins === 30) {
            return "{$hourLabel} ونص";
        }

        return "{$hourLabel} و {$mins} د";
    }
}
