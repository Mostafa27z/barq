<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Booking;
use App\Models\City;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private readonly BookingWindowService $windowService,
        private readonly SeatLayoutService $seatLayoutService,
        private readonly PaymentGatewayInterface $paymentGateway,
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
        if ($fromCityId === $toCityId) {
            throw ValidationException::withMessages([
                'to_city_id' => ['لازم تختار محافظة وصول مختلفة عن محافظة القيام.'],
            ]);
        }

        $fromCity = City::active()->find($fromCityId);
        $toCity = City::active()->find($toCityId);

        if (! $fromCity) {
            throw ValidationException::withMessages([
                'from_city_id' => ['محافظة القيام مش متاحة حالياً في النظام.'],
            ]);
        }

        if (! $toCity) {
            throw ValidationException::withMessages([
                'to_city_id' => ['محافظة الوصول مش متاحة حالياً في النظام.'],
            ]);
        }

        $this->windowService->assertDateWithinWindow($date, 'date');

        if ($tripType === Booking::TYPE_ROUND_TRIP) {
            if (! $returnDate) {
                throw ValidationException::withMessages([
                    'return_date' => ['لازم تختار ميعاد العودة في حجز الذهاب والعودة.'],
                ]);
            }

            $this->windowService->assertDateWithinWindow($returnDate, 'return_date');

            if (Carbon::parse($returnDate)->lt(Carbon::parse($date))) {
                throw ValidationException::withMessages([
                    'return_date' => ['تاريخ العودة مينفعش يكون قبل تاريخ الذهاب.'],
                ]);
            }
        }

        $outboundTrips = Trip::query()
            ->where('from_city_id', $fromCityId)
            ->where('to_city_id', $toCityId)
            ->whereDate('departure_date', $date)
            ->whereIn('status', [Trip::STATUS_SCHEDULED, Trip::STATUS_BOARDING])
            ->where('departure_at', '>', now())
            ->with(['fromCity', 'toCity', 'bus', 'busRoute'])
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
                ->with(['fromCity', 'toCity', 'bus', 'busRoute'])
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
            'outbound_trips' => $outboundTrips,
            'return_trips' => $returnTrips,
        ];
    }

    public function getTripSeats(Trip $trip): array
    {
        $trip->loadMissing(['bus', 'fromCity', 'toCity', 'busRoute']);

        $bookedSeats = Ticket::query()
            ->where('trip_id', $trip->id)
            ->where('is_active_seat', 1)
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
            'booked_seats' => $bookedSeats,
            'grid' => $grid,
        ];
    }

    /**
     * Create a confirmed booking (one_way or round_trip) atomically with seat locking.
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
                'outbound_seats' => ['لازم تختار مقعد واحد على الأقل لرحلة الذهاب.'],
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
                    'return_trip_id' => ['لازم تختار رحلة العودة.'],
                ]);
            }

            if (count($returnSeats) !== count($outboundSeats)) {
                throw ValidationException::withMessages([
                    'return_seats' => ['عدد المقاعد في رحلة العودة لازم يساوي عدد المقاعد في الذهاب.'],
                ]);
            }
        }

        return DB::transaction(function () use ($payload, $actor, $source, $tripType, $outboundSeats, $returnSeats) {
            /** @var Trip $outboundTrip */
            $outboundTrip = Trip::with(['bus', 'fromCity', 'toCity', 'busRoute'])
                ->lockForUpdate()
                ->findOrFail($payload['outbound_trip_id']);

            $this->assertTripBookable($outboundTrip, 'outbound_trip_id');
            $this->assertSeatsAvailable($outboundTrip, $outboundSeats, 'outbound_seats');

            /** @var Trip|null $returnTrip */
            $returnTrip = null;
            if ($tripType === Booking::TYPE_ROUND_TRIP) {
                $returnTrip = Trip::with(['bus', 'fromCity', 'toCity', 'busRoute'])
                    ->lockForUpdate()
                    ->findOrFail($payload['return_trip_id']);

                $this->assertTripBookable($returnTrip, 'return_trip_id');

                if (
                    $returnTrip->from_city_id !== $outboundTrip->to_city_id
                    || $returnTrip->to_city_id !== $outboundTrip->from_city_id
                ) {
                    throw ValidationException::withMessages([
                        'return_trip_id' => ['رحلة العودة لازم تكون في الاتجاه العكسي لنفس المدينتين.'],
                    ]);
                }

                if ($returnTrip->departure_at->lte($outboundTrip->departure_at)) {
                    throw ValidationException::withMessages([
                        'return_trip_id' => ['ميعاد رحلة العودة لازم يكون بعد ميعاد رحلة الذهاب.'],
                    ]);
                }

                $this->assertSeatsAvailable($returnTrip, $returnSeats, 'return_seats');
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

            $paymentMethod = $payload['payment_method'] ?? ($source === 'mobile_app' ? 'mock_card' : 'cash');
            $paymentResult = $this->paymentGateway->charge($totalAmount, $paymentMethod, [
                'actor_id' => $actor->id,
                'source' => $source,
            ]);

            $clientId = $payload['client_id'] ?? ($actor->role === User::ROLE_CLIENT ? $actor->id : null);
            $passengerName = trim((string) ($payload['passenger_name'] ?? $actor->name));
            $passengerPhone = trim((string) ($payload['passenger_phone'] ?? $actor->phone));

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
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentResult['status'],
                'transaction_reference' => $paymentResult['transaction_reference'],
                'status' => Booking::STATUS_CONFIRMED,
            ]);

            foreach ($outboundSeats as $seatNo) {
                Ticket::create([
                    'ticket_number' => $this->generateUniqueTicketNumber(),
                    'booking_id' => $booking->id,
                    'trip_id' => $outboundTrip->id,
                    'leg_type' => Ticket::LEG_OUTBOUND,
                    'from_city_id' => $outboundTrip->from_city_id,
                    'to_city_id' => $outboundTrip->to_city_id,
                    'passenger_name' => $passengerName,
                    'passenger_phone' => $passengerPhone,
                    'seat_no' => $seatNo,
                    'is_active_seat' => 1,
                    'price' => $outboundUnitPrice,
                    'qr_token' => hash('sha256', Str::uuid()->toString() . Str::random(16)),
                    'boarding_status' => Ticket::BOARDING_PENDING,
                ]);
            }

            if ($returnTrip) {
                foreach ($returnSeats as $seatNo) {
                    Ticket::create([
                        'ticket_number' => $this->generateUniqueTicketNumber(),
                        'booking_id' => $booking->id,
                        'trip_id' => $returnTrip->id,
                        'leg_type' => Ticket::LEG_RETURN,
                        'from_city_id' => $returnTrip->from_city_id,
                        'to_city_id' => $returnTrip->to_city_id,
                        'passenger_name' => $passengerName,
                        'passenger_phone' => $passengerPhone,
                        'seat_no' => $seatNo,
                        'is_active_seat' => 1,
                        'price' => $returnUnitPrice,
                        'qr_token' => hash('sha256', Str::uuid()->toString() . Str::random(16)),
                        'boarding_status' => Ticket::BOARDING_PENDING,
                    ]);
                }
            }

            return $booking->load([
                'outboundTrip.fromCity',
                'outboundTrip.toCity',
                'outboundTrip.bus',
                'outboundTrip.busRoute',
                'returnTrip.fromCity',
                'returnTrip.toCity',
                'returnTrip.bus',
                'returnTrip.busRoute',
                'tickets.fromCity',
                'tickets.toCity',
                'tickets.trip',
            ]);
        });
    }

    public function cancelBooking(Booking $booking, User $actor, ?string $reason = null): Booking
    {
        return DB::transaction(function () use ($booking, $actor, $reason) {
            /** @var Booking $locked */
            $locked = Booking::with(['outboundTrip', 'tickets'])
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if ($locked->status === Booking::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'booking' => ['الحجز ده ملغي بالفعل قبل كده.'],
                ]);
            }

            if ($actor->role === User::ROLE_CLIENT) {
                if ($locked->outboundTrip->departure_at->lte(now())) {
                    throw ValidationException::withMessages([
                        'booking' => ['مينفعش تلغي الحجز بعد ما الأتوبيس اتحرك.'],
                    ]);
                }

                $hasBoarded = $locked->tickets->contains(
                    fn (Ticket $t) => $t->boarding_status === Ticket::BOARDING_BOARDED
                );
                if ($hasBoarded) {
                    throw ValidationException::withMessages([
                        'booking' => ['مينفعش تلغي حجز تم مسح تذكرته وصعود الراكب.'],
                    ]);
                }
            }

            if ($locked->transaction_reference) {
                $this->paymentGateway->refund($locked->transaction_reference, (float) $locked->total_amount);
            }

            $locked->update([
                'status' => Booking::STATUS_CANCELLED,
                'payment_status' => 'refunded',
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            $locked->tickets()->update([
                'boarding_status' => Ticket::BOARDING_CANCELLED,
                'is_active_seat' => null,
            ]);

            return $locked->fresh([
                'outboundTrip.fromCity',
                'outboundTrip.toCity',
                'outboundTrip.bus',
                'returnTrip.fromCity',
                'returnTrip.toCity',
                'returnTrip.bus',
                'tickets.fromCity',
                'tickets.toCity',
                'tickets.trip',
            ]);
        });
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
                $field => ['المدينة دي متوقفة عن الحجز حالياً.'],
            ]);
        }

        if (! $trip->bus?->is_active) {
            throw ValidationException::withMessages([
                $field => ['الأتوبيس المخصص للرحلة دي غير متاح حالياً.'],
            ]);
        }

        if (! in_array($trip->status, [Trip::STATUS_SCHEDULED, Trip::STATUS_BOARDING], true)) {
            throw ValidationException::withMessages([
                $field => ['الرحلة دي مش متاحة للحجز حالياً.'],
            ]);
        }

        $this->windowService->assertDateWithinWindow($trip->departure_date->toDateString(), $field);

        if ($trip->departure_at->lte(now())) {
            throw ValidationException::withMessages([
                $field => ['ميعاد قيام الرحلة دي فات بالفعل.'],
            ]);
        }
    }

    /**
     * @param  list<string>  $seats
     */
    private function assertSeatsAvailable(Trip $trip, array $seats, string $field): void
    {
        $validSeats = is_array($trip->bus->seats_list) ? $trip->bus->seats_list : [];

        foreach ($seats as $seatNo) {
            if (! in_array($seatNo, $validSeats, true)) {
                throw ValidationException::withMessages([
                    $field => ["المقعد رقم {$seatNo} مش موجود في خريطة الأتوبيس ده."],
                ]);
            }
        }

        $taken = Ticket::query()
            ->where('trip_id', $trip->id)
            ->whereIn('seat_no', $seats)
            ->where('is_active_seat', 1)
            ->lockForUpdate()
            ->pluck('seat_no')
            ->all();

        if (! empty($taken)) {
            $list = implode('، ', $taken);
            throw ValidationException::withMessages([
                $field => ["المقاعد ({$list}) محجوزة بالفعل، اختار مقاعد تانية."],
            ]);
        }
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
