<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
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
            ])
            ->latest()
            ->get();

        return $this->successResponse([
            'bookings' => BookingResource::collection($bookings),
        ], 'تم جلب حجوزاتك بنجاح.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'trip_type' => ['required', 'in:one_way,round_trip'],
            'outbound_trip_id' => ['required', 'integer', 'exists:trips,id'],
            'outbound_seat' => ['nullable', 'string', 'max:10'],
            'outbound_seats' => ['nullable', 'array', 'min:1'],
            'outbound_seats.*' => ['string', 'max:10'],
            'return_trip_id' => ['nullable', 'integer', 'exists:trips,id'],
            'return_seat' => ['nullable', 'string', 'max:10'],
            'return_seats' => ['nullable', 'array', 'min:1'],
            'return_seats.*' => ['string', 'max:10'],
            'passenger_name' => ['nullable', 'string', 'max:255'],
            'passenger_phone' => ['nullable', 'string', 'min:10', 'max:20'],
            'payment_method' => ['nullable', 'in:mock_card,mock_wallet,cash'],
        ], [
            'trip_type.required' => 'لازم تحدد نوع الرحلة (ذهاب بس أو ذهاب وعودة).',
            'trip_type.in' => 'نوع الرحلة غير صحيح.',
            'outbound_trip_id.required' => 'لازم تختار رحلة الذهاب.',
            'outbound_trip_id.exists' => 'رحلة الذهاب المختارة مش موجودة.',
            'return_trip_id.exists' => 'رحلة العودة المختارة مش موجودة.',
            'payment_method.in' => 'طريقة الدفع غير مدعومة.',
        ]);

        $booking = $this->bookingService->createBooking($validated, $request->user(), 'mobile_app');

        return $this->successResponse([
            'booking' => new BookingResource($booking),
        ], 'تم تأكيد الحجز بنجاح، رحلة سعيدة.', 201);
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
            ])
            ->firstOrFail();

        return $this->successResponse([
            'booking' => new BookingResource($booking),
        ], 'تم جلب تفاصيل الحجز.');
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
            $validated['reason'] ?? 'إلغاء من العميل عبر التطبيق',
        );

        return $this->successResponse([
            'booking' => new BookingResource($updated),
        ], 'تم إلغاء الحجز واسترداد المبلغ بنجاح.');
    }
}
