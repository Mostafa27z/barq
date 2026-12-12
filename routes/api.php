<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\V1\AdApiController;
use App\Http\Controllers\Api\V1\ClientBookingApiController;
use App\Http\Controllers\Api\V1\CustomerServiceBookingController;
use App\Http\Controllers\Api\V1\DriverTripApiController;
use App\Http\Controllers\Api\V1\NotificationApiController;
use App\Http\Controllers\Api\V1\SupervisorApiController;
use App\Http\Controllers\Api\V1\TripApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->group(function () {
    Route::middleware('throttle:60,1')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->name('api.auth.register');
        Route::post('/login', [AuthController::class, 'login'])->name('api.auth.login');
        Route::post('/social', [AuthController::class, 'socialAuth'])->name('api.auth.social');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('api.auth.forgot-password');
        Route::post('/verify-reset-otp', [AuthController::class, 'verifyResetOtp'])->name('api.auth.verify-reset-otp');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('api.auth.reset-password');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me'])->name('api.auth.me');
        Route::put('/profile', [AuthController::class, 'updateProfile'])->name('api.auth.update-profile');
        Route::put('/change-password', [AuthController::class, 'changePassword'])->name('api.auth.change-password');
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
        Route::post('/logout-all', [AuthController::class, 'logoutAll'])->name('api.auth.logout-all');

        Route::middleware('throttle:60,1')->group(function () {
            Route::post('/email/send-otp', [AuthController::class, 'sendEmailVerificationOtp'])->name('api.auth.email.send-otp');
            Route::post('/email/verify-otp', [AuthController::class, 'verifyEmailOtp'])->name('api.auth.email.verify-otp');
        });
    });
});

Route::prefix('v1')->group(function () {
    // Public Discovery & 3-Day Window Endpoints
    Route::get('/cities', [TripApiController::class, 'cities'])->name('api.v1.cities');
    Route::get('/booking-dates', [TripApiController::class, 'bookingDates'])->name('api.v1.booking-dates');
    Route::get('/trips/search', [TripApiController::class, 'search'])->name('api.v1.trips.search');
    Route::get('/trips/{trip}/seats', [TripApiController::class, 'seats'])->name('api.v1.trips.seats');
    Route::get('/trips/{trip}/stops', [TripApiController::class, 'stops'])->name('api.v1.trips.stops');
    Route::get('/trips/{trip}/location', [DriverTripApiController::class, 'location'])->name('api.v1.trips.location.show');
    Route::get('/routes', [TripApiController::class, 'routes'])->name('api.v1.routes.index');
    Route::get('/help-center', [TripApiController::class, 'helpCenter'])->name('api.v1.help-center');
    Route::get('/ads', [AdApiController::class, 'index'])->name('api.v1.ads.index');

    // Notifications (Any Authenticated User)
    Route::middleware('auth:sanctum')->prefix('notifications')->group(function () {
        Route::get('/', [NotificationApiController::class, 'index'])->name('api.v1.notifications.index');
        Route::patch('/read-all', [NotificationApiController::class, 'markAllAsRead'])->name('api.v1.notifications.read-all');
        Route::patch('/{notification}/read', [NotificationApiController::class, 'markAsRead'])->name('api.v1.notifications.read');
    });

    // Driver Mobile App Endpoints
    Route::prefix('driver')->middleware(['auth:sanctum', 'role:driver'])->group(function () {
        Route::get('/trips', [DriverTripApiController::class, 'trips'])->name('api.v1.driver.trips.index');
    });

    // Shared Driver & Supervisor Trip Operations
    Route::middleware(['auth:sanctum', 'role:driver,supervisor'])->group(function () {
        Route::get('/trips/{trip}/details', [DriverTripApiController::class, 'details'])->name('api.v1.trips.details');
        Route::patch('/trips/{trip}/status', [DriverTripApiController::class, 'updateStatus'])->name('api.v1.trips.status');
        Route::patch('/trips/{trip}/stops/{stop}', [DriverTripApiController::class, 'updateStop'])->name('api.v1.trips.stops.update');
    });

    Route::middleware(['auth:sanctum', 'role:driver'])->group(function () {
        Route::post('/trips/{trip}/location', [DriverTripApiController::class, 'updateLocation'])->name('api.v1.trips.location.update');
    });

    // Client Mobile App Endpoints
    Route::prefix('client')->middleware(['auth:sanctum', 'role:client'])->group(function () {
        Route::get('/tickets', [ClientBookingApiController::class, 'tickets'])->name('api.v1.client.tickets.index');
        Route::get('/bookings', [ClientBookingApiController::class, 'index'])->name('api.v1.client.bookings.index');
        Route::post('/bookings', [ClientBookingApiController::class, 'store'])->name('api.v1.client.bookings.store');
        Route::get('/bookings/{bookingReference}', [ClientBookingApiController::class, 'show'])->name('api.v1.client.bookings.show');
        Route::post('/bookings/{bookingReference}/cancel', [ClientBookingApiController::class, 'cancel'])->name('api.v1.client.bookings.cancel');
    });

    // Customer Service & Admin Staff Booking Management Endpoints
    Route::prefix('customer-service')
        ->middleware(['auth:sanctum', 'role:customer_service,admin', 'can:manage-bookings'])
        ->group(function () {
            Route::post('/bookings/{bookingReference}/confirm', [CustomerServiceBookingController::class, 'confirm'])
                ->name('api.v1.cs.bookings.confirm');
            Route::post('/bookings/{bookingReference}/cancel', [CustomerServiceBookingController::class, 'cancel'])
                ->name('api.v1.cs.bookings.cancel');
        });

    // Supervisor Mobile App Endpoints
    Route::prefix('supervisor')->middleware(['auth:sanctum', 'role:supervisor'])->group(function () {
        Route::get('/trips', [SupervisorApiController::class, 'trips'])->name('api.v1.supervisor.trips.index');
        Route::get('/trips/{trip}', [SupervisorApiController::class, 'showTrip'])->name('api.v1.supervisor.trips.show');
        Route::get('/trips/{trip}/stops', [SupervisorApiController::class, 'stops'])->name('api.v1.supervisor.trips.stops');
        Route::patch('/trips/{trip}/stops/{stop}/next', [SupervisorApiController::class, 'markNextStop'])->name('api.v1.supervisor.trips.stops.next');
        Route::patch('/trips/{trip}/stops/{stop}/arrive', [SupervisorApiController::class, 'arriveAtStop'])->name('api.v1.supervisor.trips.stops.arrive');
        Route::post('/tickets/scan', [SupervisorApiController::class, 'scanTicket'])->name('api.v1.supervisor.tickets.scan');
        Route::patch('/trips/{trip}/status', [SupervisorApiController::class, 'updateTripStatus'])->name('api.v1.supervisor.trips.status');
    });
});

// Flutter Compatibility Alias Routes (non-versioned paths defined in Flutter ApiEndpoints)
Route::middleware(['auth:sanctum', 'role:client'])->prefix('bookings')->group(function () {
    Route::get('/', [ClientBookingApiController::class, 'tickets'])->name('api.alias.bookings.index');
    Route::post('/create', [ClientBookingApiController::class, 'store'])->name('api.alias.bookings.create');
    Route::get('/{bookingReference}', [ClientBookingApiController::class, 'show'])->name('api.alias.bookings.show');
    Route::post('/{bookingReference}/cancel', [ClientBookingApiController::class, 'cancel'])->name('api.alias.bookings.cancel');
});

Route::middleware(['auth:sanctum', 'role:driver,supervisor'])->prefix('trips')->group(function () {
    Route::get('/', [DriverTripApiController::class, 'trips'])->name('api.alias.trips.index');
    Route::get('/details', [DriverTripApiController::class, 'details'])->name('api.alias.trips.details');
});
