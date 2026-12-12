<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TripStop extends Model
{
    use HasFactory;

    public const THEME_TEAL = 'teal';
    public const THEME_ROSE = 'rose';

    public const THEMES = [
        self::THEME_TEAL,
        self::THEME_ROSE,
    ];

    protected $fillable = [
        'trip_id',
        'order_number',
        'title',
        'scheduled_at',
        'image_url',
        'asset_image_path',
        'is_next_stop',
        'is_expanded_by_default',
        'theme_variant',
        'arrived_at',
        'skipped_at',
    ];

    protected function casts(): array
    {
        return [
            'order_number' => 'integer',
            'scheduled_at' => 'datetime',
            'is_next_stop' => 'boolean',
            'is_expanded_by_default' => 'boolean',
            'arrived_at' => 'datetime',
            'skipped_at' => 'datetime',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'boarding_stop_id');
    }

    public function activeTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'boarding_stop_id')->where('is_active_seat', 1);
    }
}
