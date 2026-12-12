<?php

namespace App\Services;

use App\Exceptions\BookingStateException;
use App\Exceptions\SeatConflictException;
use App\Models\Booking;
use App\Models\City;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class BookingService
{
    public function __construct(
        private readonly BookingWindowService $windowService,
        private readonly SeatLayoutService $seatLayoutService,
    ) {}

    /**
     * Search bookable trips within the strict 3-day rolling window.
     */
    public function searchTrips(
        int $fromCityId,
        int $toCityId,
        string $date,
        string $tripType = Booking::TYPE_ONE_WAY,
        ?string $returnDate = null,
    ): array {
        $fromCity = City::active()->find($fromCityId);
        $toCity = City::active()->find($toCityId);

        if (! $fromCity) {
            throw ValidationException::withMessages([
                'from_city_id' => [__('api.bookings.from_city_unavailable')],
            ]);
        }

        if (! $toCity) {
            throw ValidationException::withMessages([
                'to_city_id' => [__('api.bookings.to_city_unavailable')],
            ]);
        }

        $this->windowService->assertDateWithinWindow($date, 'date');

        if ($tripType === Booking::TYPE_ROUND_TRIP) {
            if (! $returnDate) {
                throw ValidationException::withMessages([
                    'return_date' => [__('api.bookings.return_date_required')],
                ]);
            }

            $this->windowService->assertDateWithinWindow($returnDate, 'return_date');

            if (Carbon::parse($returnDate)->lt(Carbon::parse($date))) {
                throw ValidationException::withMessages([
                    'return_date' => [__('api.bookings.return_before_outbound_date')],
                ]);
            }
        }

        $outboundTrips = Trip::query()
            ->where('from_city_id', $fromCityId)
            ->where('to_city_id', $toCityId)
            ->whereDate('departure_date', $date)
            ->whereIn('status', [Trip::STATUS_SCHEDULED, Trip::STATUS_BOARDING])
            ->where('departure_at', '>', now())
            ->with([
                'fromCity',
                'toCity',
                'bus',
                'busRoute',
                'stops' => fn ($q) => $q->withCount('activeTickets'),
            ])
            ->withCount('activeTickets')
            ->orderBy('departure_at')
            ->get();

        $returnTrips = collect();
        if ($tripType === Booking::TYPE_ROUND_TRIP && $returnDate) {
            $returnTrips = Trip::query()
                ->where('from_city_id', $toCityId)
                ->where('to_city_id', $fromCityId)
                ->whereDate('departure_date', $returnDate)
                ->whereIn('status', [Trip::STATUS_SCHEDULED, Trip::STATUS_BOARDING])
                ->where('departure_at', '>', now())
                ->with([
                    'fromCity',
                    'toCity',
                    'bus',
                    'busRoute',
                    'stops' => fn ($q) => $q->withCount('activeTickets'),
                ])
                ->withCount('activeTickets')
                ->orderBy('departure_at')
                ->get();
        }

        return [
            'from_city' => $fromCity,
            'to_city' => $toCity,
            'trip_type' => $tripType,
            'date' => $date,
            'return_date' => $returnDate,
            'has_outbound' => $outboundTrips->isNotEmpty(),
            'has_return' => $returnTrips->isNotEmpty(),
            'outbound_trips' => $outboundTrips,
            'return_trips' => $returnTrips,
        ];
    }

    public function getTripSeats(Trip $trip): array
    {
        $trip->loadMissing(['bus', 'fromCity', 'toCity', 'busRoute']);

        $bookedSeats = Ticket::query()
            ->where('trip_id', $trip->id)
            ->whereNotNull('is_active_seat')
            ->pluck('seat_no')
            ->all();

        $grid = $this->seatLayoutService->buildSeatGrid($trip->bus, $bookedSeats);

        return [
            'trip_id' => $trip->id,
            'trip_code' => $trip->trip_code,
            'bus_name' => $trip->bus->name,
            'columns_layout' => $trip->bus->columns_layout,
            'total_seats' => $trip->bus->total_seats,
            'booked_count' => count($bookedSeats),
            'available_count' => max(0, $trip->bus->total_seats - count($bookedSeats)),
            'booked_seats' => array_values(array_map(fn (string $seatNo) => [
                'seat_no' => $seatNo,
                'status' => 'booked',
            ], $bookedSeats)),
            'grid' => $grid,
        ];
    }

    /**
     * Create a booking hold (pending_confirmation for mobile_app, confirmed for staff desk)
     * atomically inside a transaction with a row lock on the trip(s).
     */
    public function createBooking(array $payload, User $actor, string $source = 'mobile_app'): Booking
    {
        $tripType = $payload['trip_type'] ?? Booking::TYPE_ONE_WAY;

        $outboundSeats = $this->normalizeSeats(
            $payload['outbound_seats'] ?? null,
            $payload['outbound_seat'] ?? null,
        );

        if (empty($outboundSeats)) {
            throw ValidationException::withMessages([
                'outbound_seats' => [__('api.bookings.outbound_seat_required')],
            ]);
        }

        $returnSeats = [];
        if ($tripType === Booking::TYPE_ROUND_TRIP) {
            $returnSeats = $this->normalizeSeats(
                $payload['return_seats'] ?? null,
                $payload['return_seat'] ?? null,
            );

            if (empty($payload['return_trip_id'])) {
                throw ValidationException::withMessages([
                    'return_trip_id' => [__('api.bookings.return_trip_required')],
                ]);
            }

            if (count($returnSeats) !== count($outboundSeats)) {
                throw ValidationException::withMessages([
                    'return_seats' => [__('api.bookings.seats_count_mismatch')],
                ]);
            }
        }

        return DB::transaction(function () use ($payload, $actor, $source, $tripType, $outboundSeats, $returnSeats) {
            $outboundTripId = (int) $payload['outbound_trip_id'];
            $returnTripId = $tripType === Booking::TYPE_ROUND_TRIP ? (int) $payload['return_trip_id'] : null;

            $tripIdsToLock = array_values(array_unique(array_filter([$outboundTripId, $returnTripId])));
            sort($tripIdsToLock);

            $lockedTrips = Trip::with(['bus', 'fromCity', 'toCity', 'busRoute'])
                ->whereIn('id', $tripIdsToLock)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /** @var Trip $outboundTrip */
            $outboundTrip = $lockedTrips->get($outboundTripId) ?? Trip::findOrFail($outboundTripId);

            $this->assertTripBookable($outboundTrip, 'outbound_trip_id');
            $this->assertSeatsAvailable($outboundTrip, $outboundSeats, Ticket::LEG_OUTBOUND);
            $outboundStopId = $this->resolveBoardingStopId(
                $outboundTrip,
                $payload['outbound_stop_id'] ?? null,
                'outbound_stop_id',
            );

            /** @var Trip|null $returnTrip */
            $returnTrip = null;
            $returnStopId = null;
            if ($tripType === Booking::TYPE_ROUND_TRIP && $returnTripId !== null) {
                $returnTrip = $lockedTrips->get($returnTripId) ?? Trip::findOrFail($returnTripId);

                $this->assertTripBookable($returnTrip, 'return_trip_id');

                if (
                    $returnTrip->from_city_id !== $outboundTrip->to_city_id
                    || $returnTrip->to_city_id !== $outboundTrip->from_city_id
                ) {
                    throw ValidationException::withMessages([
                        'return_trip_id' => [__('api.bookings.return_wrong_direction')],
                    ]);
                }

                if ($returnTrip->departure_at->lte($outboundTrip->departure_at)) {
                    throw ValidationException::withMessages([
                        'return_trip_id' => [__('api.bookings.return_before_outbound_time')],
                    ]);
                }

                $this->assertSeatsAvailable($returnTrip, $returnSeats, Ticket::LEG_RETURN);
                $returnStopId = $this->resolveBoardingStopId(
                    $returnTrip,
                    $payload['return_stop_id'] ?? null,
                    'return_stop_id',
                );
            }

            $seatsCount = count($outboundSeats);
            $outboundUnitPrice = (float) $outboundTrip->price;
            $returnUnitPrice = $returnTrip ? (float) $returnTrip->price : 0.0;
            $subtotal = ($outboundUnitPrice + $returnUnitPrice) * $seatsCount;

            $discountPerSeat = $returnTrip
                ? (float) ($outboundTrip->busRoute?->round_trip_discount ?? 0)
                : 0.0;
            $discountAmount = min($subtotal, $discountPerSeat * $seatsCount);
            $totalAmount = max(0, round($subtotal - $discountAmount, 2));

            $clientId = $payload['client_id'] ?? ($actor->role === User::ROLE_CLIENT ? $actor->id : null);
            $passengerName = trim((string) ($payload['passenger_name'] ?? $actor->name));
            $passengerPhone = trim((string) ($payload['passenger_phone'] ?? $actor->phone ?? ''));

            if ($passengerPhone === '') {
                throw ValidationException::withMessages([
                    'passenger_phone' => [__('api.validation.profile_phone_required')],
                ]);
            }

            $isMobileHold = $source === 'mobile_app';
            $expiresAt = null;
            $status = Booking::STATUS_CONFIRMED;
            $confirmedById = $actor->id;
            $confirmedAt = now();

            if ($isMobileHold) {
                $status = Booking::STATUS_PENDING_CONFIRMATION;
                $confirmedById = null;
                $confirmedAt = null;

                $holdMinutes = $this->getHoldMinutes();
                $candidateExpiry = now()->copy()->addMinutes($holdMinutes);
                $earliestDeparture = $outboundTrip->departure_at->copy();
                if ($returnTrip && $returnTrip->departure_at->lt($earliestDeparture)) {
                    $earliestDeparture = $returnTrip->departure_at->copy();
                }

                $expiresAt = $candidateExpiry->gt($earliestDeparture)
                    ? $earliestDeparture
                    : $candidateExpiry;
            }

            $booking = Booking::create([
                'booking_reference' => $this->generateUniqueReference('BRQ-'),
                'client_id' => $clientId,
                'booked_by_id' => $actor->id,
                'booking_source' => $source,
                'passenger_name' => $passengerName,
                'passenger_phone' => $passengerPhone,
                'trip_type' => $tripType,
                'outbound_trip_id' => $outboundTrip->id,
                'return_trip_id' => $returnTrip?->id,
                'seats_count' => $seatsCount,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'status' => $status,
                'expires_at' => $expiresAt,
                'confirmed_by_id' => $confirmedById,
                'confirmed_at' => $confirmedAt,
            ]);

            $this->insertLegTickets(
                $booking,
                $outboundTrip,
                Ticket::LEG_OUTBOUND,
                $outboundSeats,
                $outboundStopId,
                $passengerName,
                $passengerPhone,
                $outboundUnitPrice,
            );

            if ($returnTrip) {
                $this->insertLegTickets(
                    $booking,
                    $returnTrip,
                    Ticket::LEG_RETURN,
                    $returnSeats,
                    $returnStopId,
                    $passengerName,
                    $passengerPhone,
                    $returnUnitPrice,
                );
            }

            return $booking->load($this->bookingRelations());
        });
    }

    /**
     * Confirm a pending_confirmation booking hold without releasing or rewriting its tickets.
     */
    public function confirmBooking(Booking $booking, User $staff): Booking
    {
        return DB::transaction(function () use ($booking, $staff) {
            /** @var Booking $locked */
            $locked = Booking::with(['outboundTrip', 'returnTrip'])
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if ($locked->status === Booking::STATUS_CONFIRMED) {
                throw new BookingStateException('BOOKING_ALREADY_CONFIRMED', __('api.bookings.already_confirmed'));
            }

            if ($locked->status === Booking::STATUS_CANCELLED) {
                throw new BookingStateException('BOOKING_ALREADY_CANCELLED', __('api.bookings.already_cancelled'));
            }

            if ($locked->status === Booking::STATUS_EXPIRED) {
                throw new BookingStateException('BOOKING_EXPIRED', __('api.bookings.already_expired'));
            }

            if (
                $locked->outboundTrip->departure_at->lte(now())
                || ($locked->returnTrip && $locked->returnTrip->departure_at->lte(now()))
            ) {
                throw new BookingStateException('TRIP_ALREADY_DEPARTED', __('api.bookings.cannot_confirm_departed'));
            }

            if ($locked->expires_at && $locked->expires_at->lte(now())) {
                throw new BookingStateException('BOOKING_EXPIRED', __('api.bookings.already_expired'));
            }

            $locked->update([
                'status' => Booking::STATUS_CONFIRMED,
                'expires_at' => null,
                'confirmed_by_id' => $staff->id,
                'confirmed_at' => now(),
            ]);

            return $locked->fresh($this->bookingRelations());
        });
    }

    /**
     * Cancel a booking (or only its return leg when $leg === 'return') and release held seats.
     */
    public function cancelBooking(Booking $booking, User $actor, ?string $reason = null, string $leg = 'all'): Booking
    {
        return DB::transaction(function () use ($booking, $actor, $reason, $leg) {
            /** @var Booking $locked */
            $locked = Booking::with(['outboundTrip', 'returnTrip', 'tickets'])
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if ($locked->status === Booking::STATUS_CANCELLED) {
                throw new BookingStateException('BOOKING_ALREADY_CANCELLED', __('api.bookings.already_cancelled'));
            }

            if ($locked->status === Booking::STATUS_EXPIRED) {
                throw new BookingStateException('BOOKING_EXPIRED', __('api.bookings.already_expired'));
            }

            if ($leg === 'return') {
                if ($locked->trip_type !== Booking::TYPE_ROUND_TRIP || $locked->return_trip_id === null) {
                    throw new BookingStateException('RETURN_LEG_NOT_FOUND', __('api.bookings.no_return_leg'));
                }

                $activeReturnTickets = $locked->tickets
                    ->where('leg_type', Ticket::LEG_RETURN)
                    ->whereNotNull('is_active_seat');

                if ($activeReturnTickets->isEmpty()) {
                    throw new BookingStateException('RETURN_LEG_ALREADY_CANCELLED', __('api.bookings.return_leg_already_cancelled'));
                }

                if ($actor->role === User::ROLE_CLIENT) {
                    if ($locked->returnTrip && $locked->returnTrip->departure_at->lte(now())) {
                        throw new BookingStateException('TRIP_ALREADY_DEPARTED', __('api.bookings.cannot_cancel_after_departure'));
                    }

                    $returnBoarded = $activeReturnTickets->contains(
                        fn (Ticket $t) => $t->boarding_status === Ticket::BOARDING_BOARDED
                    );
                    if ($returnBoarded) {
                        throw new BookingStateException('PASSENGER_ALREADY_BOARDED', __('api.bookings.cannot_cancel_boarded'));
                    }
                }

                $locked->tickets()
                    ->where('leg_type', Ticket::LEG_RETURN)
                    ->whereNotNull('is_active_seat')
                    ->update([
                        'boarding_status' => Ticket::BOARDING_CANCELLED,
                        'is_active_seat' => null,
                    ]);

                $outboundUnitPrice = (float) $locked->outboundTrip->price;
                $newSubtotal = round($outboundUnitPrice * $locked->seats_count, 2);

                $locked->update([
                    'trip_type' => Booking::TYPE_ONE_WAY,
                    'return_trip_id' => null,
                    'subtotal' => $newSubtotal,
                    'discount_amount' => 0,
                    'total_amount' => $newSubtotal,
                ]);

                return $locked->fresh($this->bookingRelations());
            }

            if ($actor->role === User::ROLE_CLIENT) {
                if ($locked->outboundTrip->departure_at->lte(now())) {
                    throw new BookingStateException('TRIP_ALREADY_DEPARTED', __('api.bookings.cannot_cancel_after_departure'));
                }

                $hasBoarded = $locked->tickets
                    ->whereNotNull('is_active_seat')
                    ->contains(fn (Ticket $t) => $t->boarding_status === Ticket::BOARDING_BOARDED);

                if ($hasBoarded) {
                    throw new BookingStateException('PASSENGER_ALREADY_BOARDED', __('api.bookings.cannot_cancel_boarded'));
                }
            }

            $locked->update([
                'status' => Booking::STATUS_CANCELLED,
                'expires_at' => null,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            $locked->tickets()
                ->whereNotNull('is_active_seat')
                ->update([
                    'boarding_status' => Ticket::BOARDING_CANCELLED,
                    'is_active_seat' => null,
                ]);

            return $locked->fresh($this->bookingRelations());
        });
    }

    private function getHoldMinutes(): int
    {
        $raw = config('booking.hold_minutes');

        if (! is_int($raw) && ! (is_string($raw) && ctype_digit($raw))) {
            throw new InvalidArgumentException('booking.hold_minutes must be a positive integer.');
        }

        $minutes = (int) $raw;
        if ($minutes <= 0) {
            throw new InvalidArgumentException('booking.hold_minutes must be a positive integer.');
        }

        return $minutes;
    }

    /**
     * @param  list<string>  $seats
     */
    private function insertLegTickets(
        Booking $booking,
        Trip $trip,
        string $legType,
        array $seats,
        ?int $boardingStopId,
        string $passengerName,
        string $passengerPhone,
        float $unitPrice,
    ): void {
        foreach ($seats as $seatNo) {
            try {
                Ticket::create([
                    'ticket_number' => $this->generateUniqueTicketNumber(),
                    'booking_id' => $booking->id,
                    'trip_id' => $trip->id,
                    'leg_type' => $legType,
                    'from_city_id' => $trip->from_city_id,
                    'to_city_id' => $trip->to_city_id,
                    'boarding_stop_id' => $boardingStopId,
                    'passenger_name' => $passengerName,
                    'passenger_phone' => $passengerPhone,
                    'seat_no' => $seatNo,
                    'is_active_seat' => 1,
                    'price' => $unitPrice,
                    'qr_token' => hash('sha256', Str::uuid()->toString() . Str::random(16)),
                    'boarding_status' => Ticket::BOARDING_PENDING,
                ]);
            } catch (QueryException $e) {
                if ($this->isUniqueConstraintViolation($e)) {
                    throw $this->buildSeatConflictException($trip, [$seatNo], $legType);
                }

                throw $e;
            }
        }
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        if (in_array($sqlState, ['23000', '23505'], true)) {
            return true;
        }

        $msg = $e->getMessage();

        return str_contains($msg, 'UNIQUE constraint failed')
            || str_contains($msg, 'Duplicate entry')
            || str_contains($msg, 'tickets_active_seat_unique');
    }

    /**
     * @return list<string>
     */
    private function normalizeSeats(mixed $seatsArray, mixed $singleSeat): array
    {
        $raw = [];
        if (is_array($seatsArray)) {
            $raw = $seatsArray;
        } elseif (! empty($singleSeat)) {
            $raw = [$singleSeat];
        }

        return array_values(array_unique(array_filter(array_map(
            fn ($s) => strtoupper(trim((string) $s)),
            $raw
        ))));
    }

    private function assertTripBookable(Trip $trip, string $field): void
    {
        if (! $trip->fromCity?->is_active || ! $trip->toCity?->is_active) {
            throw ValidationException::withMessages([
                $field => [__('api.bookings.city_inactive')],
            ]);
        }

        if (! $trip->bus?->is_active) {
            throw ValidationException::withMessages([
                $field => [__('api.bookings.bus_unavailable')],
            ]);
        }

        if (! in_array($trip->status, [Trip::STATUS_SCHEDULED, Trip::STATUS_BOARDING], true)) {
            throw ValidationException::withMessages([
                $field => [__('api.bookings.trip_not_bookable')],
            ]);
        }

        $this->windowService->assertDateWithinWindow($trip->departure_date->toDateString(), $field);

        if ($trip->departure_at->lte(now())) {
            throw ValidationException::withMessages([
                $field => [__('api.bookings.trip_departed')],
            ]);
        }
    }

    /**
     * @param  list<string>  $seats
     */
    private function assertSeatsAvailable(Trip $trip, array $seats, string $leg): void
    {
        $field = $leg === Ticket::LEG_RETURN ? 'return_seats' : 'outbound_seats';
        $validSeats = is_array($trip->bus->seats_list) ? $trip->bus->seats_list : [];

        foreach ($seats as $seatNo) {
            if (! in_array($seatNo, $validSeats, true)) {
                throw ValidationException::withMessages([
                    $field => [__('api.bookings.seat_invalid', ['seat' => $seatNo])],
                ]);
            }
        }

        $taken = Ticket::query()
            ->where('trip_id', $trip->id)
            ->whereIn('seat_no', $seats)
            ->whereNotNull('is_active_seat')
            ->lockForUpdate()
            ->pluck('seat_no')
            ->all();

        if (! empty($taken)) {
            throw $this->buildSeatConflictException($trip, $taken, $leg);
        }
    }

    /**
     * @param  list<string>  $taken
     */
    private function buildSeatConflictException(Trip $trip, array $taken, string $leg): SeatConflictException
    {
        $separator = app()->getLocale() === 'en' ? ', ' : '، ';
        $list = implode($separator, $taken);

        return new SeatConflictException(
            $trip,
            array_values($taken),
            $leg,
            __('api.bookings.seats_taken', ['seats' => $list]),
        );
    }

    private function resolveBoardingStopId(Trip $trip, mixed $stopId, string $field): ?int
    {
        if (! empty($stopId)) {
            $resolvedId = $trip->stops()->where('id', (int) $stopId)->value('id');
            if (! $resolvedId) {
                throw ValidationException::withMessages([
                    $field => [__('api.bookings.invalid_boarding_stop')],
                ]);
            }

            return (int) $resolvedId;
        }

        $defaultId = $trip->stops()->orderBy('order_number')->value('id');

        return $defaultId ? (int) $defaultId : null;
    }

    /**
     * @return array<int|string, mixed>
     */
    private function bookingRelations(): array
    {
        return [
            'outboundTrip.fromCity',
            'outboundTrip.toCity',
            'outboundTrip.bus',
            'outboundTrip.busRoute',
            'outboundTrip.stops' => fn ($q) => $q->withCount('activeTickets'),
            'returnTrip.fromCity',
            'returnTrip.toCity',
            'returnTrip.bus',
            'returnTrip.busRoute',
            'returnTrip.stops' => fn ($q) => $q->withCount('activeTickets'),
            'tickets.fromCity',
            'tickets.toCity',
            'tickets.trip.bus',
            'tickets.trip.busRoute',
            'tickets.boardingStop',
        ];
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
