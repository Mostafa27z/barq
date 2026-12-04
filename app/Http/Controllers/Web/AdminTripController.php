<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Trip;
use App\Models\TripStop;
use App\Models\User;
use App\Services\BookingWindowService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AdminTripController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Trip::query()
            ->with(['fromCity', 'toCity', 'bus', 'driver', 'supervisor', 'busRoute'])
            ->withCount('activeTickets')
            ->orderBy('departure_at');

        if ($request->filled('date')) {
            $query->whereDate('departure_date', $request->string('date'));
        } else {
            $query->whereDate('departure_date', '>=', Carbon::today()->toDateString());
        }

        $trips = $query->get()->map(fn (Trip $t) => [
            'id' => $t->id,
            'trip_code' => $t->trip_code,
            'bus_route_id' => $t->bus_route_id,
            'from_city' => $t->fromCity->name,
            'from_code' => $t->fromCity->code,
            'to_city' => $t->toCity->name,
            'to_code' => $t->toCity->code,
            'bus_id' => $t->bus_id,
            'bus_name' => $t->bus->name,
            'total_seats' => $t->bus->total_seats,
            'booked_seats' => $t->active_tickets_count,
            'driver_id' => $t->driver_id,
            'driver_name' => $t->driver?->name ?? 'بدون سواق',
            'supervisor_id' => $t->supervisor_id,
            'supervisor_name' => $t->supervisor?->name ?? 'بدون مشرف',
            'departure_date' => $t->departure_date->toDateString(),
            'departure_time_24' => $t->departure_at->format('H:i'),
            'departure_date_formatted' => BookingWindowService::formatArabicDate($t->departure_at),
            'departure_time' => BookingWindowService::formatArabicTime($t->departure_at),
            'arrival_time' => BookingWindowService::formatArabicTime($t->arrival_at),
            'price' => (float) $t->price,
            'status' => $t->status,
            'status_label' => $t->statusLabel(),
        ]);

        return Inertia::render('Admin/Trips/Index', [
            'trips' => $trips,
            'routes' => BusRoute::active()->with(['fromCity', 'toCity'])->get()->map(fn (BusRoute $r) => [
                'id' => $r->id,
                'label' => "{$r->fromCity->name} -> {$r->toCity->name}",
                'one_way_price' => (float) $r->one_way_price,
                'duration_minutes' => $r->duration_minutes,
            ]),
            'buses' => Bus::active()->get(['id', 'name', 'plate_number', 'total_seats']),
            'drivers' => User::where('role', User::ROLE_DRIVER)->where('is_active', true)->get(['id', 'name', 'phone']),
            'supervisors' => User::where('role', User::ROLE_SUPERVISOR)->where('is_active', true)->get(['id', 'name', 'phone']),
            'filterDate' => $request->input('date', ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bus_route_id' => ['required', 'integer', 'exists:bus_routes,id'],
            'bus_id' => ['required', 'integer', 'exists:buses,id'],
            'driver_id' => ['nullable', 'integer', 'exists:users,id'],
            'supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
            'departure_date' => ['required', 'date'],
            'departure_time' => ['required', 'date_format:H:i'],
            'price' => ['nullable', 'numeric', 'min:1'],
            'generate_for_3_days' => ['nullable', 'boolean'],
        ], [
            'bus_route_id.required' => 'لازم تختار خط السير.',
            'bus_id.required' => 'لازم تختار الأتوبيس.',
            'departure_date.required' => 'تاريخ الرحلة مطلوب.',
            'departure_time.required' => 'ساعة القيام مطلوبة.',
        ]);

        $route = BusRoute::with(['fromCity', 'toCity'])->findOrFail($validated['bus_route_id']);
        $baseDate = Carbon::parse($validated['departure_date']);
        $daysToCreate = ! empty($validated['generate_for_3_days']) ? [0, 1, 2] : [0];
        $created = 0;

        foreach ($daysToCreate as $offset) {
            $d = $baseDate->copy()->addDays($offset);
            $departureAt = Carbon::parse($d->toDateString() . ' ' . $validated['departure_time']);
            if ($departureAt->lte(now())) {
                continue;
            }

            $arrivalAt = $departureAt->copy()->addMinutes($route->duration_minutes);

            $trip = Trip::create([
                'trip_code' => 'TRP-' . $d->format('Ymd') . '-' . strtoupper(Str::random(4)),
                'bus_route_id' => $route->id,
                'from_city_id' => $route->from_city_id,
                'to_city_id' => $route->to_city_id,
                'bus_id' => $validated['bus_id'],
                'driver_id' => $validated['driver_id'] ?? null,
                'supervisor_id' => $validated['supervisor_id'] ?? null,
                'departure_date' => $d->toDateString(),
                'departure_at' => $departureAt,
                'arrival_at' => $arrivalAt,
                'price' => $validated['price'] ?: $route->one_way_price,
                'status' => Trip::STATUS_SCHEDULED,
            ]);

            TripStop::create([
                'trip_id' => $trip->id,
                'order_number' => 1,
                'title' => $route->fromCity?->station_name ?: $route->fromCity?->name,
                'scheduled_at' => $departureAt,
                'is_next_stop' => true,
                'is_expanded_by_default' => true,
                'theme_variant' => TripStop::THEME_TEAL,
            ]);

            TripStop::create([
                'trip_id' => $trip->id,
                'order_number' => 2,
                'title' => $route->toCity?->station_name ?: $route->toCity?->name,
                'scheduled_at' => $arrivalAt,
                'is_next_stop' => false,
                'is_expanded_by_default' => false,
                'theme_variant' => TripStop::THEME_ROSE,
            ]);

            $created++;
        }

        if ($created === 0) {
            return back()->withErrors([
                'departure_time' => 'الميعاد المختار فات بالفعل، اختار وقت في المستقبل.',
            ]);
        }

        $msg = $created > 1 ? "تم إنشاء {$created} رحلات بنجاح." : 'تم إضافة الرحلة للجدول بنجاح.';

        return back()->with('success', $msg);
    }

    public function update(Request $request, Trip $trip): RedirectResponse
    {
        $validated = $request->validate([
            'bus_id' => ['required', 'integer', 'exists:buses,id'],
            'driver_id' => ['nullable', 'integer', 'exists:users,id'],
            'supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
            'price' => ['required', 'numeric', 'min:1'],
            'status' => ['required', 'in:scheduled,boarding,departed,arrived,cancelled'],
        ]);

        $trip->update($validated);

        return back()->with('success', 'تم تحديث بيانات الرحلة.');
    }

    public function cancel(Trip $trip): RedirectResponse
    {
        $trip->update(['status' => Trip::STATUS_CANCELLED]);

        return back()->with('success', 'تم إلغاء الرحلة.');
    }
}
