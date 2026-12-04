<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    use HasFactory;

    public const LEG_OUTBOUND = 'outbound';
    public const LEG_RETURN = 'return';

    public const BOARDING_PENDING = 'pending';
    public const BOARDING_BOARDED = 'boarded';
    public const BOARDING_NO_SHOW = 'no_show';
    public const BOARDING_CANCELLED = 'cancelled';

    protected $fillable = [
        'ticket_number',
        'booking_id',
        'trip_id',
        'leg_type',
        'from_city_id',
        'to_city_id',
        'boarding_stop_id',
        'passenger_name',
        'passenger_phone',
        'seat_no',
        'is_active_seat',
        'price',
        'qr_token',
        'boarding_status',
        'boarded_at',
        'checked_by_supervisor_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active_seat' => 'integer',
            'price' => 'decimal:2',
            'boarded_at' => 'datetime',
        ];
    }

    public function boardingStatusLabel(): string
    {
        return match ($this->boarding_status) {
            self::BOARDING_PENDING => __('api.boarding_statuses.pending'),
            self::BOARDING_BOARDED => __('api.boarding_statuses.boarded'),
            self::BOARDING_NO_SHOW => __('api.boarding_statuses.no_show'),
            self::BOARDING_CANCELLED => __('api.boarding_statuses.cancelled'),
            default => $this->boarding_status,
        };
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function fromCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'from_city_id');
    }

    public function toCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'to_city_id');
    }

    public function checkedBySupervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by_supervisor_id');
    }

    public function boardingStop(): BelongsTo
    {
        return $this->belongsTo(TripStop::class, 'boarding_stop_id');
    }
}
