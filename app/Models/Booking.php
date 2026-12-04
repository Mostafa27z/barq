<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasFactory;

    public const TYPE_ONE_WAY = 'one_way';
    public const TYPE_ROUND_TRIP = 'round_trip';

    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'booking_reference',
        'client_id',
        'booked_by_id',
        'booking_source',
        'passenger_name',
        'passenger_phone',
        'trip_type',
        'outbound_trip_id',
        'return_trip_id',
        'seats_count',
        'subtotal',
        'discount_amount',
        'total_amount',
        'payment_method',
        'payment_status',
        'transaction_reference',
        'status',
        'cancelled_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'seats_count' => 'integer',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public function tripTypeLabel(): string
    {
        return $this->trip_type === self::TYPE_ROUND_TRIP
            ? __('api.trip_types.round_trip')
            : __('api.trip_types.one_way');
    }

    public function statusLabel(): string
    {
        return $this->status === self::STATUS_CONFIRMED
            ? __('api.booking_statuses.confirmed')
            : __('api.booking_statuses.cancelled');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function bookedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by_id');
    }

    public function outboundTrip(): BelongsTo
    {
        return $this->belongsTo(Trip::class, 'outbound_trip_id');
    }

    public function returnTrip(): BelongsTo
    {
        return $this->belongsTo(Trip::class, 'return_trip_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
