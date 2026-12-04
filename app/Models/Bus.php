<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bus extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'company_name',
        'seat_class',
        'plate_number',
        'total_seats',
        'columns_layout',
        'seats_list',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'total_seats' => 'integer',
            'seats_list' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }
}
