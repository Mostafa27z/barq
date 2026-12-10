<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\CancelBookingRequest;
use App\Http\Requests\V1\StoreBookingRequest;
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

    public function store(StoreBookingRequest $request): JsonResponse
    {
        $booking = $this->bookingService->createBooking($request->validated(), $request->user(), 'mobile_app');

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

    public function cancel(CancelBookingRequest $request, string $bookingReference): JsonResponse
    {
        $booking = Booking::query()
            ->where('booking_reference', $bookingReference)
            ->where('client_id', $request->user()->id)
            ->firstOrFail();

        $validated = $request->validated();
        $leg = $validated['leg'] ?? 'all';

        $updated = $this->bookingService->cancelBooking(
            $booking,
            $request->user(),
            $validated['reason'] ?? __('api.bookings.client_cancel_reason'),
            $leg,
        );

        $message = $leg === 'return'
            ? __('api.bookings.return_leg_cancelled')
            : __('api.bookings.cancelled');

        return $this->successResponse([
            'booking' => new BookingResource($updated),
        ], $message);
    }
}
