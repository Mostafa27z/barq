<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    use HasFactory;

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_BOARDING = 'boarding';
    public const STATUS_DEPARTED = 'departed';
    public const STATUS_ARRIVED = 'arrived';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'trip_code',
        'boarding_code',
        'bus_route_id',
        'from_city_id',
        'to_city_id',
        'bus_id',
        'driver_id',
        'supervisor_id',
        'departure_date',
        'departure_at',
        'arrival_at',
        'price',
        'status',
        'notes',
        'current_lat',
        'current_lng',
        'current_bearing',
        'current_speed',
        'location_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'departure_date' => 'date:Y-m-d',
            'departure_at' => 'datetime',
            'arrival_at' => 'datetime',
            'price' => 'decimal:2',
            'current_lat' => 'float',
            'current_lng' => 'float',
            'current_bearing' => 'float',
            'current_speed' => 'float',
            'location_updated_at' => 'datetime',
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_SCHEDULED => __('api.trip_statuses.scheduled'),
            self::STATUS_BOARDING => __('api.trip_statuses.boarding'),
            self::STATUS_DEPARTED => __('api.trip_statuses.departed'),
            self::STATUS_ARRIVED => __('api.trip_statuses.arrived'),
            self::STATUS_CANCELLED => __('api.trip_statuses.cancelled'),
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    public function busRoute(): BelongsTo
    {
        return $this->belongsTo(BusRoute::class, 'bus_route_id');
    }

    public function fromCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'from_city_id');
    }

    public function toCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'to_city_id');
    }

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function activeTickets(): HasMany
    {
        return $this->hasMany(Ticket::class)->where('is_active_seat', 1);
    }

    public function stops(): HasMany
    {
        return $this->hasMany(TripStop::class)->orderBy('order_number');
    }
}
