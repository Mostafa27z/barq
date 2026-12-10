<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\TripStop;
use App\Models\User;
use App\Services\SeatLayoutService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GenerateUpcomingTrips extends Command
{
    protected $signature = 'trips:generate-upcoming
                            {--days=14 : Number of days starting from today}
                            {--tickets=2 : Number of sample tickets to create per new trip}
                            {--times=09:00,15:30,21:00 : Comma-separated HH:MM departure times per day}';

    protected $description = 'Generate scheduled trips, stops, and sample tickets for the next N days across all active routes.';

    public function __construct(
        private readonly SeatLayoutService $seatLayoutService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $ticketsPerTrip = max(0, (int) $this->option('tickets'));
        $times = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('times')))));

        if (empty($times)) {
            $this->error('At least one departure time (HH:MM) must be provided via --times.');

            return self::FAILURE;
        }

        $routes = BusRoute::active()->with(['fromCity', 'toCity'])->get();
        $buses = Bus::active()->get();

        if ($routes->isEmpty() || $buses->isEmpty()) {
            $this->error('No active routes or buses found. Run `php artisan db:seed` or add routes/buses first.');

            return self::FAILURE;
        }

        $drivers = User::where('role', User::ROLE_DRIVER)->where('is_active', true)->get();
        $supervisors = User::where('role', User::ROLE_SUPERVISOR)->where('is_active', true)->get();
        $clients = User::where('role', User::ROLE_CLIENT)->where('is_active', true)->get();
        $staffActor = User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_CUSTOMER_SERVICE])->where('is_active', true)->first()
            ?? $clients->first();

        if ($ticketsPerTrip > 0 && ! $staffActor) {
            $this->error('No active user found to assign generated bookings.');

            return self::FAILURE;
        }

        $today = Carbon::today();
        $createdTrips = 0;
        $createdStops = 0;
        $createdTickets = 0;
        $skipped = 0;

        for ($dayOffset = 0; $dayOffset < $days; $dayOffset++) {
            $date = $today->copy()->addDays($dayOffset);

            foreach ($routes as $routeIdx => $route) {
                foreach ($times as $timeIdx => $timeStr) {
                    $departureAt = Carbon::parse($date->toDateString() . ' ' . $timeStr);

                    if ($departureAt->lte(now())) {
                        $skipped++;
                        continue;
                    }

                    $exists = Trip::query()
                        ->where('bus_route_id', $route->id)
                        ->where('departure_at', $departureAt)
                        ->exists();

                    if ($exists) {
                        $skipped++;
                        continue;
                    }

                    $bus = $buses[($routeIdx + $timeIdx + $dayOffset) % $buses->count()];
                    $driver = $drivers->isNotEmpty() ? $drivers[($routeIdx + $timeIdx) % $drivers->count()] : null;
                    $supervisor = $supervisors->isNotEmpty() ? $supervisors[($routeIdx + $timeIdx) % $supervisors->count()] : null;
                    $client = $clients->isNotEmpty() ? $clients[($routeIdx + $dayOffset) % $clients->count()] : null;

                    DB::transaction(function () use (
                        $date,
                        $departureAt,
                        $route,
                        $bus,
                        $driver,
                        $supervisor,
                        $client,
                        $staffActor,
                        $ticketsPerTrip,
                        &$createdTrips,
                        &$createdStops,
                        &$createdTickets,
                    ) {
                        $arrivalAt = $departureAt->copy()->addMinutes($route->duration_minutes);

                        $trip = Trip::create([
                            'trip_code' => $this->generateUniqueTripCode($date),
                            'bus_route_id' => $route->id,
                            'from_city_id' => $route->from_city_id,
                            'to_city_id' => $route->to_city_id,
                            'bus_id' => $bus->id,
                            'driver_id' => $driver?->id,
                            'supervisor_id' => $supervisor?->id,
                            'departure_date' => $date->toDateString(),
                            'departure_at' => $departureAt,
                            'arrival_at' => $arrivalAt,
                            'price' => $route->one_way_price,
                            'status' => Trip::STATUS_SCHEDULED,
                        ]);
                        $createdTrips++;

                        $fromStation = $route->fromCity?->station_name ?: $route->fromCity?->name ?: 'محطة القيام';
                        $toStation = $route->toCity?->station_name ?: $route->toCity?->name ?: 'محطة الوصول';

                        $originStop = TripStop::create([
                            'trip_id' => $trip->id,
                            'order_number' => 1,
                            'title' => "1 - {$fromStation}",
                            'scheduled_at' => $departureAt,
                            'is_next_stop' => true,
                            'is_expanded_by_default' => true,
                            'theme_variant' => TripStop::THEME_TEAL,
                        ]);

                        TripStop::create([
                            'trip_id' => $trip->id,
                            'order_number' => 2,
                            'title' => "2 - {$toStation}",
                            'scheduled_at' => $arrivalAt,
                            'is_next_stop' => false,
                            'is_expanded_by_default' => false,
                            'theme_variant' => TripStop::THEME_ROSE,
                        ]);
                        $createdStops += 2;

                        if ($ticketsPerTrip > 0) {
                            $seatsPool = is_array($bus->seats_list) && ! empty($bus->seats_list)
                                ? $bus->seats_list
                                : $this->seatLayoutService->generateSeats($bus->total_seats, $bus->columns_layout);

                            $selectedSeats = array_slice($seatsPool, 0, min($ticketsPerTrip, count($seatsPool)));

                            if (! empty($selectedSeats)) {
                                $unitPrice = (float) $trip->price;
                                $seatsCount = count($selectedSeats);
                                $subtotal = round($unitPrice * $seatsCount, 2);

                                $passengerName = $client?->name ?? $staffActor->name;
                                $passengerPhone = $client?->phone ?? $staffActor->phone ?? '01000000000';

                                $booking = Booking::create([
                                    'booking_reference' => $this->generateUniqueReference('BRQ-'),
                                    'client_id' => $client?->id,
                                    'booked_by_id' => $staffActor->id,
                                    'booking_source' => 'cli_generator',
                                    'passenger_name' => $passengerName,
                                    'passenger_phone' => $passengerPhone,
                                    'trip_type' => Booking::TYPE_ONE_WAY,
                                    'outbound_trip_id' => $trip->id,
                                    'seats_count' => $seatsCount,
                                    'subtotal' => $subtotal,
                                    'discount_amount' => 0,
                                    'total_amount' => $subtotal,
                                    'status' => Booking::STATUS_CONFIRMED,
                                    'confirmed_by_id' => $staffActor->id,
                                    'confirmed_at' => now(),
                                ]);

                                foreach ($selectedSeats as $seatNo) {
                                    Ticket::create([
                                        'ticket_number' => $this->generateUniqueTicketNumber(),
                                        'booking_id' => $booking->id,
                                        'trip_id' => $trip->id,
                                        'leg_type' => Ticket::LEG_OUTBOUND,
                                        'from_city_id' => $trip->from_city_id,
                                        'to_city_id' => $trip->to_city_id,
                                        'boarding_stop_id' => $originStop->id,
                                        'passenger_name' => $passengerName,
                                        'passenger_phone' => $passengerPhone,
                                        'seat_no' => $seatNo,
                                        'is_active_seat' => 1,
                                        'price' => $unitPrice,
                                        'qr_token' => hash('sha256', Str::uuid()->toString() . Str::random(16)),
                                        'boarding_status' => Ticket::BOARDING_PENDING,
                                    ]);
                                    $createdTickets++;
                                }
                            }
                        }
                    });
                }
            }
        }

        $this->info("Generated {$createdTrips} trip(s), {$createdStops} stop(s), and {$createdTickets} ticket(s) for the next {$days} day(s). Skipped {$skipped} past/existing slot(s).");

        return self::SUCCESS;
    }

    private function generateUniqueTripCode(Carbon $date): string
    {
        do {
            $code = 'TRP-' . $date->format('Ymd') . '-' . strtoupper(Str::random(4));
        } while (Trip::where('trip_code', $code)->exists());

        return $code;
    }

    private function generateUniqueReference(string $prefix): string
    {
        do {
            $ref = $prefix . strtoupper(Str::random(6));
        } while (Booking::where('booking_reference', $ref)->exists());

        return $ref;
    }

    private function generateUniqueTicketNumber(): string
    {
        do {
            $num = 'TKT-' . random_int(100000, 999999);
        } while (Ticket::where('ticket_number', $num)->exists());

        return $num;
    }
}
