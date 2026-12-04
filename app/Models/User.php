<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_CUSTOMER_SERVICE = 'customer_service';
    public const ROLE_DRIVER = 'driver';
    public const ROLE_SUPERVISOR = 'supervisor';
    public const ROLE_CLIENT = 'client';

    public const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_CUSTOMER_SERVICE,
        self::ROLE_DRIVER,
        self::ROLE_SUPERVISOR,
        self::ROLE_CLIENT,
    ];

    public const WEB_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_CUSTOMER_SERVICE,
        self::ROLE_DRIVER,
    ];

    public const MOBILE_ROLES = [
        self::ROLE_CLIENT,
        self::ROLE_SUPERVISOR,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone',
        'email',
        'avatar',
        'role',
        'national_id',
        'is_active',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public static function roleLabels(): array
    {
        return [
            self::ROLE_ADMIN => __('api.roles.admin'),
            self::ROLE_CUSTOMER_SERVICE => __('api.roles.customer_service'),
            self::ROLE_DRIVER => __('api.roles.driver'),
            self::ROLE_SUPERVISOR => __('api.roles.supervisor'),
            self::ROLE_CLIENT => __('api.roles.client'),
        ];
    }

    public function roleLabel(): string
    {
        return self::roleLabels()[$this->role] ?? $this->role;
    }

    public function isWebAllowed(): bool
    {
        return in_array($this->role, self::WEB_ROLES, true);
    }

    public function isMobileAllowed(): bool
    {
        return in_array($this->role, self::MOBILE_ROLES, true);
    }

    public function hasVerifiedEmail(): bool
    {
        return ! is_null($this->email_verified_at);
    }

    public function driverTrips(): HasMany
    {
        return $this->hasMany(Trip::class, 'driver_id');
    }

    public function supervisorTrips(): HasMany
    {
        return $this->hasMany(Trip::class, 'supervisor_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'client_id');
    }

    public function createdBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'booked_by_id');
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }
}
