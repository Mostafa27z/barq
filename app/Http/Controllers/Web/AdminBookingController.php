<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminBookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
    ) {}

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
                'bookedBy',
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

        $bookings = $query->take(50)->get()->map(fn (Booking $b) => [
            ...(new BookingResource($b))->resolve(),
            'booked_by_name' => $b->bookedBy?->name,
        ]);

        return Inertia::render('Admin/Bookings/Index', [
            'bookings' => $bookings,
            'search' => $request->input('search', ''),
        ]);
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $this->bookingService->cancelBooking(
            $booking,
            $request->user(),
            $request->input('reason', 'إلغاء من إدارة النظام'),
        );

        return back()->with('success', "تم إلغاء الحجز رقم {$booking->booking_reference} وتحرير المقاعد.");
    }
}
