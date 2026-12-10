<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\CancelBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerServiceBookingController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly BookingService $bookingService,
    ) {}

    public function confirm(Request $request, string $bookingReference): JsonResponse
    {
        $booking = Booking::query()
            ->where('booking_reference', $bookingReference)
            ->firstOrFail();

        $updated = $this->bookingService->confirmBooking($booking, $request->user());

        return $this->successResponse([
            'booking' => new BookingResource($updated),
        ], __('api.bookings.confirmed_by_cs'));
    }

    public function cancel(CancelBookingRequest $request, string $bookingReference): JsonResponse
    {
        $booking = Booking::query()
            ->where('booking_reference', $bookingReference)
            ->firstOrFail();

        $validated = $request->validated();
        $leg = $validated['leg'] ?? 'all';

        $updated = $this->bookingService->cancelBooking(
            $booking,
            $request->user(),
            $validated['reason'] ?? __('api.bookings.cs_cancel_reason'),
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
