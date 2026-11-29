<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Bus;
use App\Models\City;
use App\Models\Ticket;
use App\Models\Trip;
use App\Services\BookingWindowService;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function index(): Response
    {
        $today = Carbon::today();
        $windowEnd = Carbon::today()->addDays(2);

        $todayTripsCount = Trip::whereDate('departure_date', $today)
            ->where('status', '!=', Trip::STATUS_CANCELLED)
            ->count();

        $windowTripsCount = Trip::whereBetween('departure_date', [$today->toDateString(), $windowEnd->toDateString()])
            ->where('status', '!=', Trip::STATUS_CANCELLED)
            ->count();

        $confirmedBookingsCount = Booking::where('status', Booking::STATUS_CONFIRMED)
            ->whereDate('created_at', '>=', $today->copy()->subDays(2))
            ->count();

        $windowRevenue = (float) Booking::where('status', Booking::STATUS_CONFIRMED)
            ->where('payment_status', 'paid')
            ->sum('total_amount');

        $upcomingTrips = Trip::with(['fromCity', 'toCity', 'bus', 'driver', 'supervisor'])
            ->withCount('activeTickets')
            ->whereBetween('departure_date', [$today->toDateString(), $windowEnd->toDateString()])
            ->orderBy('departure_at')
            ->take(8)
            ->get()
            ->map(fn (Trip $t) => [
                'id' => $t->id,
                'trip_code' => $t->trip_code,
                'from_city' => $t->fromCity->name,
                'from_code' => $t->fromCity->code,
                'to_city' => $t->toCity->name,
                'to_code' => $t->toCity->code,
                'bus_name' => $t->bus->name,
                'total_seats' => $t->bus->total_seats,
                'booked_seats' => $t->active_tickets_count,
                'departure_date' => BookingWindowService::formatArabicDate($t->departure_at),
                'departure_time' => BookingWindowService::formatArabicTime($t->departure_at),
                'price' => (float) $t->price,
                'status' => $t->status,
                'status_label' => $t->statusLabel(),
                'driver_name' => $t->driver?->name ?? 'لم يتحدد',
                'supervisor_name' => $t->supervisor?->name ?? 'لم يتحدد',
            ]);

        $recentBookings = Booking::with(['outboundTrip.fromCity', 'outboundTrip.toCity'])
            ->latest()
            ->take(6)
            ->get()
            ->map(fn (Booking $b) => [
                'id' => $b->id,
                'booking_reference' => $b->booking_reference,
                'passenger_name' => $b->passenger_name,
                'passenger_phone' => $b->passenger_phone,
                'route_label' => "{$b->outboundTrip->fromCity->name} - {$b->outboundTrip->toCity->name}",
                'trip_type_label' => $b->tripTypeLabel(),
                'seats_count' => $b->seats_count,
                'total_amount' => (float) $b->total_amount,
                'status' => $b->status,
                'status_label' => $b->statusLabel(),
                'created_at' => $b->created_at->format('Y-m-d H:i'),
            ]);

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'today_trips' => $todayTripsCount,
                'window_trips' => $windowTripsCount,
                'active_cities' => City::active()->count(),
                'active_buses' => Bus::active()->count(),
                'confirmed_bookings' => $confirmedBookingsCount,
                'active_tickets' => Ticket::where('is_active_seat', 1)->count(),
                'total_revenue' => $windowRevenue,
            ],
            'upcomingTrips' => $upcomingTrips,
            'recentBookings' => $recentBookings,
        ]);
    }
}
