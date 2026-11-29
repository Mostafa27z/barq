<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\BookingWindowService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DriverDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $trips = Trip::query()
            ->where('driver_id', $request->user()->id)
            ->whereDate('departure_date', '>=', Carbon::today()->toDateString())
            ->with(['fromCity', 'toCity', 'bus', 'supervisor', 'busRoute'])
            ->withCount('activeTickets')
            ->orderBy('departure_at')
            ->get()
            ->map(fn (Trip $t) => [
                'id' => $t->id,
                'trip_code' => $t->trip_code,
                'from_city' => $t->fromCity->name,
                'from_code' => $t->fromCity->code,
                'from_station' => $t->fromCity->station_name,
                'to_city' => $t->toCity->name,
                'to_code' => $t->toCity->code,
                'to_station' => $t->toCity->station_name,
                'bus_name' => $t->bus->name,
                'plate_number' => $t->bus->plate_number,
                'total_seats' => $t->bus->total_seats,
                'booked_seats' => $t->active_tickets_count,
                'departure_date' => $t->departure_date->toDateString(),
                'departure_date_formatted' => BookingWindowService::formatArabicDate($t->departure_at),
                'departure_time' => BookingWindowService::formatArabicTime($t->departure_at),
                'arrival_time' => BookingWindowService::formatArabicTime($t->arrival_at),
                'duration_formatted' => $t->busRoute?->formattedDuration(),
                'supervisor_name' => $t->supervisor?->name ?? 'لم يتحدد',
                'supervisor_phone' => $t->supervisor?->phone,
                'status' => $t->status,
                'status_label' => $t->statusLabel(),
            ]);

        return Inertia::render('Driver/Trips', [
            'trips' => $trips,
        ]);
    }
}
