<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Http\Resources\TicketResource;
use App\Models\Booking;
use App\Models\Ticket;
use App\Services\BookingService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientBookingApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly BookingService $bookingService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $bookings = Booking::query()
            ->where('client_id', $request->user()->id)
            ->with([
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
                'tickets.trip.bus',
                'tickets.trip.busRoute',
                'tickets.boardingStop',
            ])
            ->latest()
            ->get();

        return $this->successResponse([
            'bookings' => BookingResource::collection($bookings),
        ], __('api.bookings.list_fetched'));
    }

    public function tickets(Request $request): JsonResponse
    {
        $tickets = Ticket::query()
            ->whereHas('booking', fn ($q) => $q->where('client_id', $request->user()->id))
            ->with([
                'fromCity',
                'toCity',
                'trip.bus',
                'trip.busRoute',
                'boardingStop',
            ])
            ->latest()
            ->get();

        return $this->successResponse([
            'tickets' => TicketResource::collection($tickets),
        ], __('api.bookings.tickets_fetched'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'trip_type' => ['required', 'in:one_way,round_trip'],
            'outbound_trip_id' => ['required', 'integer', 'exists:trips,id'],
            'outbound_seat' => ['nullable', 'string', 'max:10'],
            'outbound_seats' => ['nullable', 'array', 'min:1'],
            'outbound_seats.*' => ['string', 'max:10'],
            'outbound_stop_id' => ['nullable', 'integer', 'exists:trip_stops,id'],
            'return_trip_id' => ['nullable', 'integer', 'exists:trips,id'],
            'return_seat' => ['nullable', 'string', 'max:10'],
            'return_seats' => ['nullable', 'array', 'min:1'],
            'return_seats.*' => ['string', 'max:10'],
            'return_stop_id' => ['nullable', 'integer', 'exists:trip_stops,id'],
            'passenger_name' => ['nullable', 'string', 'max:255'],
            'passenger_phone' => ['nullable', 'string', 'min:10', 'max:20'],
            'payment_method' => ['nullable', 'in:mock_card,mock_wallet,cash'],
        ], [
            'trip_type.required' => __('api.validation.trip_type_required'),
            'trip_type.in' => __('api.validation.trip_type_invalid'),
            'outbound_trip_id.required' => __('api.validation.outbound_trip_required'),
            'outbound_trip_id.exists' => __('api.validation.outbound_trip_exists'),
            'return_trip_id.exists' => __('api.validation.return_trip_exists'),
            'payment_method.in' => __('api.validation.payment_method_in'),
        ]);

        $booking = $this->bookingService->createBooking($validated, $request->user(), 'mobile_app');

        return $this->successResponse([
            'booking' => new BookingResource($booking),
        ], __('api.bookings.created'), 201);
    }

    public function show(Request $request, string $bookingReference): JsonResponse
    {
        $booking = Booking::query()
            ->where('booking_reference', $bookingReference)
            ->where('client_id', $request->user()->id)
            ->with([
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
                'tickets.trip.bus',
                'tickets.trip.busRoute',
                'tickets.boardingStop',
            ])
            ->firstOrFail();

        return $this->successResponse([
            'booking' => new BookingResource($booking),
        ], __('api.bookings.details_fetched'));
    }

    public function cancel(Request $request, string $bookingReference): JsonResponse
    {
        $booking = Booking::query()
            ->where('booking_reference', $bookingReference)
            ->where('client_id', $request->user()->id)
            ->firstOrFail();

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $updated = $this->bookingService->cancelBooking(
            $booking,
            $request->user(),
            $validated['reason'] ?? __('api.bookings.client_cancel_reason'),
        );

        return $this->successResponse([
            'booking' => new BookingResource($updated),
        ], __('api.bookings.cancelled'));
    }
}
