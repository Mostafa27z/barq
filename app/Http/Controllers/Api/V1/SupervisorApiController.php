<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\StopItemResource;
use App\Http\Resources\TicketResource;
use App\Http\Resources\TripResource;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\TripStop;
use App\Services\BookingService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupervisorApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly BookingService $bookingService,
    ) {}

    public function trips(Request $request): JsonResponse
    {
        $query = Trip::query()
            ->where('supervisor_id', $request->user()->id)
            ->with(['fromCity', 'toCity', 'bus', 'busRoute', 'driver'])
            ->withCount([
                'activeTickets',
                'activeTickets as boarded_tickets_count' => fn ($q) => $q->where('boarding_status', Ticket::BOARDING_BOARDED),
            ])
            ->orderBy('departure_at');

        if ($request->filled('date')) {
            $query->whereDate('departure_date', $request->string('date'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $trips = $query->get();

        return $this->successResponse([
            'trips' => $trips->map(function (Trip $trip) {
                $resource = (new TripResource($trip))->resolve();
                $resource['boarded_seats_count'] = (int) ($trip->boarded_tickets_count ?? 0);

                return $resource;
            }),
        ], __('api.supervisor.trips_fetched'));
    }

    public function showTrip(Request $request, Trip $trip): JsonResponse
    {
        if ($trip->supervisor_id !== $request->user()->id) {
            return $this->errorResponse(__('api.supervisor.trip_unauthorized'), 403);
        }

        $trip->load(['fromCity', 'toCity', 'bus', 'busRoute', 'driver', 'supervisor']);
        $seatsData = $this->bookingService->getTripSeats($trip);

        $stops = $trip->stops()->withCount('activeTickets')->get();

        $tickets = Ticket::query()
            ->where('trip_id', $trip->id)
            ->where('is_active_seat', 1)
            ->with(['fromCity', 'toCity', 'trip.bus', 'trip.busRoute', 'boardingStop'])
            ->orderBy('seat_no')
            ->get();

        return $this->successResponse([
            'trip' => new TripResource($trip),
            'seats' => $seatsData,
            'stops' => StopItemResource::collection($stops),
            'manifest' => TicketResource::collection($tickets),
            'summary' => [
                'total_seats' => $trip->bus->total_seats,
                'booked_count' => $tickets->count(),
                'boarded_count' => $tickets->where('boarding_status', Ticket::BOARDING_BOARDED)->count(),
                'pending_count' => $tickets->where('boarding_status', Ticket::BOARDING_PENDING)->count(),
            ],
        ], __('api.supervisor.manifest_fetched'));
    }

    public function stops(Request $request, Trip $trip): JsonResponse
    {
        if ($trip->supervisor_id !== $request->user()->id) {
            return $this->errorResponse(__('api.supervisor.trip_unauthorized'), 403);
        }

        $stops = $trip->stops()->withCount('activeTickets')->get();

        return $this->successResponse([
            'trip_id' => $trip->id,
            'trip_code' => $trip->trip_code,
            'stops' => StopItemResource::collection($stops),
        ], __('api.supervisor.stops_fetched'));
    }

    public function markNextStop(Request $request, Trip $trip, TripStop $stop): JsonResponse
    {
        if ($trip->supervisor_id !== $request->user()->id) {
            return $this->errorResponse(__('api.supervisor.trip_unauthorized'), 403);
        }

        if ($stop->trip_id !== $trip->id) {
            return $this->errorResponse(__('api.supervisor.stop_not_in_trip'), 422);
        }

        DB::transaction(function () use ($trip, $stop) {
            $trip->stops()->update(['is_next_stop' => false]);
            $stop->update(['is_next_stop' => true]);
        });

        $stops = $trip->stops()->withCount('activeTickets')->get();

        return $this->successResponse([
            'stops' => StopItemResource::collection($stops),
        ], __('api.supervisor.next_stop_updated'));
    }

    public function arriveAtStop(Request $request, Trip $trip, TripStop $stop): JsonResponse
    {
        if ($trip->supervisor_id !== $request->user()->id) {
            return $this->errorResponse(__('api.supervisor.trip_unauthorized'), 403);
        }

        if ($stop->trip_id !== $trip->id) {
            return $this->errorResponse(__('api.supervisor.stop_not_in_trip'), 422);
        }

        DB::transaction(function () use ($trip, $stop) {
            $stop->update([
                'arrived_at' => now(),
                'is_next_stop' => false,
            ]);

            $trip->stops()->where('id', '!=', $stop->id)->update(['is_next_stop' => false]);

            $nextStop = $trip->stops()
                ->whereNull('arrived_at')
                ->where('order_number', '>', $stop->order_number)
                ->orderBy('order_number')
                ->first();

            if ($nextStop) {
                $nextStop->update(['is_next_stop' => true]);
            }
        });

        $stops = $trip->stops()->withCount('activeTickets')->get();

        return $this->successResponse([
            'stops' => StopItemResource::collection($stops),
        ], __('api.supervisor.stop_arrived'));
    }

    public function scanTicket(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'qr_token' => ['nullable', 'string'],
            'ticket_number' => ['nullable', 'string'],
            'trip_id' => ['nullable', 'integer', 'exists:trips,id'],
        ]);

        if (empty($validated['qr_token']) && empty($validated['ticket_number'])) {
            return $this->errorResponse(__('api.supervisor.qr_or_ticket_required'), 422);
        }

        return DB::transaction(function () use ($request, $validated) {
            $query = Ticket::query()->with(['trip.fromCity', 'trip.toCity', 'trip.bus', 'fromCity', 'toCity'])->lockForUpdate();

            if (! empty($validated['qr_token'])) {
                $query->where('qr_token', $validated['qr_token']);
            } else {
                $query->where('ticket_number', $validated['ticket_number']);
            }

            /** @var Ticket|null $ticket */
            $ticket = $query->first();

            if (! $ticket) {
                return $this->errorResponse(__('api.supervisor.ticket_not_found'), 404);
            }

            if ($ticket->trip->supervisor_id !== $request->user()->id) {
                return $this->errorResponse(__('api.supervisor.ticket_unauthorized'), 403);
            }

            if (! empty($validated['trip_id']) && (int) $validated['trip_id'] !== $ticket->trip_id) {
                return $this->errorResponse(__('api.supervisor.ticket_wrong_trip'), 422);
            }

            if ($ticket->boarding_status === Ticket::BOARDING_CANCELLED || $ticket->is_active_seat !== 1) {
                return $this->errorResponse(__('api.supervisor.ticket_cancelled'), 422);
            }

            if ($ticket->boarding_status === Ticket::BOARDING_BOARDED) {
                return $this->errorResponse(__('api.supervisor.ticket_already_boarded'), 422);
            }

            $ticket->update([
                'boarding_status' => Ticket::BOARDING_BOARDED,
                'boarded_at' => now(),
                'checked_by_supervisor_id' => $request->user()->id,
            ]);

            return $this->successResponse([
                'ticket' => new TicketResource($ticket->fresh(['fromCity', 'toCity', 'trip.bus', 'trip.busRoute', 'boardingStop'])),
            ], __('api.supervisor.passenger_boarded', ['seat' => $ticket->seat_no]));
        });
    }

    public function updateTripStatus(Request $request, Trip $trip): JsonResponse
    {
        if ($trip->supervisor_id !== $request->user()->id) {
            return $this->errorResponse(__('api.supervisor.trip_unauthorized'), 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:boarding,departed,arrived'],
        ], [
            'status.required' => __('api.validation.trip_status_required'),
            'status.in' => __('api.validation.trip_status_in'),
        ]);

        $trip->update([
            'status' => $validated['status'],
        ]);

        $trip->load(['fromCity', 'toCity', 'bus', 'busRoute', 'driver', 'supervisor'])->loadCount('activeTickets');

        return $this->successResponse([
            'trip' => new TripResource($trip),
        ], __('api.supervisor.trip_status_updated'));
    }
}
