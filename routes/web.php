<?php

use App\Http\Controllers\Web\AdminAdController;
use App\Http\Controllers\Web\AdminBookingController;
use App\Http\Controllers\Web\AdminBusController;
use App\Http\Controllers\Web\AdminCityController;
use App\Http\Controllers\Web\AdminDashboardController;
use App\Http\Controllers\Web\AdminRouteController;
use App\Http\Controllers\Web\AdminTripController;
use App\Http\Controllers\Web\AdminUserController;
use App\Http\Controllers\Web\CsBookingController;
use App\Http\Controllers\Web\DriverDashboardController;
use App\Http\Controllers\Web\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebAuthController::class, 'home'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [WebAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Admin Dashboard Routes
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/cities', [AdminCityController::class, 'index'])->name('cities.index');
    Route::post('/cities', [AdminCityController::class, 'store'])->name('cities.store');
    Route::put('/cities/{city}', [AdminCityController::class, 'update'])->name('cities.update');
    Route::patch('/cities/{city}/toggle', [AdminCityController::class, 'toggle'])->name('cities.toggle');

    Route::get('/buses', [AdminBusController::class, 'index'])->name('buses.index');
    Route::post('/buses', [AdminBusController::class, 'store'])->name('buses.store');
    Route::put('/buses/{bus}', [AdminBusController::class, 'update'])->name('buses.update');
    Route::patch('/buses/{bus}/toggle', [AdminBusController::class, 'toggle'])->name('buses.toggle');

    Route::get('/routes', [AdminRouteController::class, 'index'])->name('routes.index');
    Route::post('/routes', [AdminRouteController::class, 'store'])->name('routes.store');
    Route::put('/routes/{busRoute}', [AdminRouteController::class, 'update'])->name('routes.update');
    Route::patch('/routes/{busRoute}/toggle', [AdminRouteController::class, 'toggle'])->name('routes.toggle');

    Route::get('/trips', [AdminTripController::class, 'index'])->name('trips.index');
    Route::post('/trips', [AdminTripController::class, 'store'])->name('trips.store');
    Route::put('/trips/{trip}', [AdminTripController::class, 'update'])->name('trips.update');
    Route::patch('/trips/{trip}/cancel', [AdminTripController::class, 'cancel'])->name('trips.cancel');

    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/toggle', [AdminUserController::class, 'toggle'])->name('users.toggle');

    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
    Route::post('/bookings/{booking}/cancel', [AdminBookingController::class, 'cancel'])->name('bookings.cancel');

    Route::get('/ads', [AdminAdController::class, 'index'])->name('ads.index');
    Route::post('/ads', [AdminAdController::class, 'store'])->name('ads.store');
    Route::put('/ads/{ad}', [AdminAdController::class, 'update'])->name('ads.update');
    Route::patch('/ads/{ad}/toggle', [AdminAdController::class, 'toggle'])->name('ads.toggle');
    Route::delete('/ads/{ad}', [AdminAdController::class, 'destroy'])->name('ads.destroy');
});

// Customer Service Desk Routes (Admin can also access CS desk)
Route::prefix('cs')->name('cs.')->middleware(['auth', 'role:customer_service,admin'])->group(function () {
    Route::get('/booking', [CsBookingController::class, 'create'])->name('booking');
    Route::get('/trips/search', [CsBookingController::class, 'searchTrips'])->name('trips.search');
    Route::get('/trips/{trip}/seats', [CsBookingController::class, 'tripSeats'])->name('trips.seats');
    Route::get('/clients/lookup', [CsBookingController::class, 'lookupClient'])->name('clients.lookup');
    Route::post('/bookings', [CsBookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings', [CsBookingController::class, 'index'])->name('bookings.index');
    Route::post('/bookings/{booking}/cancel', [CsBookingController::class, 'cancel'])->name('bookings.cancel');
});

// Driver Portal Routes
Route::prefix('driver')->name('driver.')->middleware(['auth', 'role:driver'])->group(function () {
    Route::get('/trips', [DriverDashboardController::class, 'index'])->name('trips');
});
