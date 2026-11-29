<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Http\Resources\TripResource;
use App\Models\Booking;
use App\Models\City;
use App\Models\Trip;
use App\Models\User;
use App\Services\BookingService;
use App\Services\BookingWindowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CsBookingController extends Controller
{
    public function __construct(
        private readonly BookingWindowService $windowService,
        private readonly BookingService $bookingService,
    ) {}

    public function create(): Response
    {
        return Inertia::render('CS/BookingDesk', [
            'cities' => City::active()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'code', 'station_name']),
            'allowedDates' => $this->windowService->getAllowedDates(),
        ]);
    }

    public function searchTrips(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from_city_id' => ['required', 'integer', 'exists:cities,id'],
            'to_city_id' => ['required', 'integer', 'exists:cities,id'],
            'date' => ['required', 'date'],
            'trip_type' => ['required', 'in:one_way,round_trip'],
            'return_date' => ['nullable', 'date'],
        ]);

        $result = $this->bookingService->searchTrips(
            (int) $validated['from_city_id'],
            (int) $validated['to_city_id'],
            $validated['date'],
            $validated['trip_type'],
            $validated['return_date'] ?? null,
        );

        return response()->json([
            'success' => true,
            'outbound_trips' => TripResource::collection($result['outbound_trips'])->resolve(),
            'return_trips' => TripResource::collection($result['return_trips'])->resolve(),
        ]);
    }

    public function tripSeats(Trip $trip): JsonResponse
    {
        return response()->json([
            'success' => true,
            'seats' => $this->bookingService->getTripSeats($trip),
        ]);
    }

    public function lookupClient(Request $request): JsonResponse
    {
        $phone = trim((string) $request->query('phone', ''));
        if ($phone === '') {
            return response()->json(['client' => null]);
        }

        $client = User::where('phone', $phone)->first(['id', 'name', 'phone', 'email', 'role']);

        return response()->json(['client' => $client]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'trip_type' => ['required', 'in:one_way,round_trip'],
            'outbound_trip_id' => ['required', 'integer', 'exists:trips,id'],
            'outbound_seats' => ['required', 'array', 'min:1'],
            'outbound_seats.*' => ['string', 'max:10'],
            'return_trip_id' => ['nullable', 'integer', 'exists:trips,id'],
            'return_seats' => ['nullable', 'array'],
            'return_seats.*' => ['string', 'max:10'],
            'passenger_name' => ['required', 'string', 'max:255'],
            'passenger_phone' => ['required', 'string', 'min:10', 'max:20'],
            'payment_method' => ['required', 'in:cash,mock_card,mock_wallet'],
            'client_id' => ['nullable', 'integer', 'exists:users,id'],
        ], [
            'passenger_name.required' => 'اسم الراكب مطلوب.',
            'passenger_phone.required' => 'رقم موبايل الراكب مطلوب.',
            'outbound_seats.required' => 'لازم تختار مقعد واحد على الأقل.',
        ]);

        $source = $request->user()->role === User::ROLE_ADMIN ? 'admin_dashboard' : 'cs_dashboard';
        $booking = $this->bookingService->createBooking($validated, $request->user(), $source);

        return back()
            ->with('success', "تم تأكيد الحجز رقم {$booking->booking_reference} بنجاح.")
            ->with('created_booking', (new BookingResource($booking))->resolve());
    }

    public function index(Request $request): Response
    {
        $query = Booking::query()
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
            ->latest();

        if ($request->filled('search')) {
            $q = trim((string) $request->string('search'));
            $query->where(function ($sub) use ($q) {
                $sub->where('booking_reference', 'like', "%{$q}%")
                    ->orWhere('passenger_phone', 'like', "%{$q}%")
                    ->orWhere('passenger_name', 'like', "%{$q}%")
                    ->orWhereHas('tickets', fn ($t) => $t->where('ticket_number', 'like', "%{$q}%"));
            });
        }

        $bookings = $query->take(50)->get()->map(fn (Booking $b) => (new BookingResource($b))->resolve());

        return Inertia::render('CS/BookingsIndex', [
            'bookings' => $bookings,
            'search' => $request->input('search', ''),
        ]);
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $this->bookingService->cancelBooking(
            $booking,
            $request->user(),
            $request->input('reason', 'إلغاء من مكتب خدمة العملاء'),
        );

        return back()->with('success', "تم إلغاء الحجز {$booking->booking_reference} وتحرير المقاعد.");
    }
}
