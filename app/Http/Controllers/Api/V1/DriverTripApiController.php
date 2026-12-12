<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\StopItemResource;
use App\Http\Resources\TicketResource;
use App\Http\Resources\TripResource;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\TripStop;
use App\Models\User;
use App\Services\BookingWindowService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DriverTripApiController extends Controller
{
    use ApiResponseTrait;

    public function trips(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Trip::query()
            ->when(
                $user->role === User::ROLE_DRIVER,
                fn ($q) => $q->where('driver_id', $user->id),
                fn ($q) => $q->where('supervisor_id', $user->id),
            )
            ->with(['fromCity', 'toCity', 'bus', 'busRoute', 'driver', 'supervisor'])
            ->withCount([
                'stops',
                'stops as completed_stops_count' => fn ($q) => $q->where(fn ($sq) => $sq->whereNotNull('arrived_at')->orWhereNotNull('skipped_at')),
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

        $trips = $query->get()->map(function (Trip $trip) {
            $base = (new TripResource($trip))->resolve();
            $depTime = $trip->departure_at ? BookingWindowService::formatLocalizedTime($trip->departure_at) : '';
            $arrTime = $trip->arrival_at ? BookingWindowService::formatLocalizedTime($trip->arrival_at) : '';
            $totalSteps = (int) ($trip->stops_count ?? 0);
            $completedSteps = (int) ($trip->completed_stops_count ?? 0);

            return [
                ...$base,
                'title' => $trip->departure_at?->isToday()
                    ? __('api.dates.relative.0')
                    : ($trip->departure_at ? BookingWindowService::formatLocalizedDate($trip->departure_at) : $trip->trip_code),
                'time' => trim("{$depTime} - {$arrTime}", ' -'),
                'route' => "({$trip->trip_code}) {$trip->fromCity?->name} - {$trip->toCity?->name}",
                'riders_boarded' => (int) ($trip->boarded_tickets_count ?? 0),
                'total_riders' => (int) ($trip->active_tickets_count ?? 0),
                'current_step' => min($totalSteps, $completedSteps + 1),
                'total_steps' => $totalSteps,
                'image_url' => null,
            ];
        });

        return $this->successResponse([
            'trips' => $trips,
        ], __('api.driver.trips_fetched'));
    }

    public function details(Request $request, ?Trip $trip = null): JsonResponse
    {
        if (! $trip) {
            $tripId = $request->query('trip_id');
            if (! $tripId) {
                return $this->errorResponse(__('api.driver.trip_id_required'), 422);
            }
            $trip = Trip::findOrFail($tripId);
        }

        if (! $this->userOwnsTrip($request->user(), $trip)) {
            return $this->errorResponse(__('api.driver.trip_unauthorized'), 403);
        }

        $trip->load(['fromCity', 'toCity', 'bus', 'busRoute', 'driver', 'supervisor']);
        $stops = $trip->stops()->withCount('activeTickets')->get();

        $tickets = Ticket::query()
            ->where('trip_id', $trip->id)
            ->whereNotNull('is_active_seat')
            ->with(['booking', 'fromCity', 'toCity', 'trip.fromCity', 'trip.toCity', 'trip.bus', 'trip.busRoute', 'boardingStop'])
            ->orderBy('seat_no')
            ->get();

        $distanceKm = (int) ($trip->busRoute?->distance_km ?? 0);
        $durationLabel = $trip->busRoute?->formattedDuration() ?? '';

        return $this->successResponse([
            'trip_id' => $trip->id,
            'trip_code' => $trip->trip_code,
            'route_title' => "({$trip->trip_code}) {$trip->fromCity?->name} - {$trip->toCity?->name}",
            'distance_label' => "{$distanceKm} km",
            'duration_label' => $durationLabel,
            'riders_count' => $tickets->count(),
            'boarding_code' => $trip->boarding_code ?? (string) $trip->id,
            'status' => $trip->status,
            'stops' => StopItemResource::collection($stops),
            'manifest' => TicketResource::collection($tickets),
        ], __('api.driver.trip_details_fetched'));
    }

    public function updateStatus(Request $request, Trip $trip): JsonResponse
    {
        if (! $this->userOwnsTrip($request->user(), $trip)) {
            return $this->errorResponse(__('api.driver.trip_unauthorized'), 403);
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

        return $this->successResponse([
            'trip_id' => $trip->id,
            'status' => $trip->status,
        ], __('api.supervisor.trip_status_updated'));
    }

    public function updateLocation(Request $request, Trip $trip): JsonResponse
    {
        if ($trip->driver_id !== $request->user()->id) {
            return $this->errorResponse(__('api.driver.trip_unauthorized'), 403);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'bearing' => ['nullable', 'numeric', 'between:0,360'],
            'speed' => ['nullable', 'numeric', 'min:0'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        $trip->update([
            'current_lat' => $validated['latitude'],
            'current_lng' => $validated['longitude'],
            'current_bearing' => $validated['bearing'] ?? null,
            'current_speed' => $validated['speed'] ?? null,
            'location_updated_at' => ! empty($validated['recorded_at']) ? $validated['recorded_at'] : now(),
        ]);

        return $this->successResponse(null, __('api.driver.location_updated'));
    }

    public function location(Trip $trip): JsonResponse
    {
        if (is_null($trip->current_lat) || is_null($trip->current_lng)) {
            return $this->errorResponse(__('api.driver.location_unavailable'), 404);
        }

        return $this->successResponse([
            'trip_id' => $trip->id,
            'latitude' => (float) $trip->current_lat,
            'longitude' => (float) $trip->current_lng,
            'bearing' => $trip->current_bearing !== null ? (float) $trip->current_bearing : null,
            'speed' => $trip->current_speed !== null ? (float) $trip->current_speed : null,
            'updated_at' => $trip->location_updated_at?->toISOString(),
        ], __('api.driver.location_fetched'));
    }

    public function updateStop(Request $request, Trip $trip, TripStop $stop): JsonResponse
    {
        if (! $this->userOwnsTrip($request->user(), $trip)) {
            return $this->errorResponse(__('api.driver.trip_unauthorized'), 403);
        }

        if ($stop->trip_id !== $trip->id) {
            return $this->errorResponse(__('api.supervisor.stop_not_in_trip'), 422);
        }

        $validated = $request->validate([
            'action' => ['required', 'in:skip,arrive,set_next'],
        ]);

        $action = $validated['action'];

        if ($action === 'skip' && $stop->activeTickets()->count() > 0) {
            return $this->errorResponse(__('api.driver.cannot_skip_stop_with_riders'), 422);
        }

        DB::transaction(function () use ($trip, $stop, $action) {
            if ($action === 'set_next') {
                $trip->stops()->update(['is_next_stop' => false]);
                $stop->update(['is_next_stop' => true]);

                return;
            }

            $stop->update([
                'arrived_at' => $action === 'arrive' ? now() : $stop->arrived_at,
                'skipped_at' => $action === 'skip' ? now() : $stop->skipped_at,
                'is_next_stop' => false,
            ]);

            $trip->stops()->where('id', '!=', $stop->id)->update(['is_next_stop' => false]);

            $nextStop = $trip->stops()
                ->whereNull('arrived_at')
                ->whereNull('skipped_at')
                ->where('order_number', '>', $stop->order_number)
                ->orderBy('order_number')
                ->first();

            if ($nextStop) {
                $nextStop->update(['is_next_stop' => true]);
            }
        });

        $stop->refresh();

        return $this->successResponse([
            'stop_id' => (string) $stop->id,
            'arrived_at' => $stop->arrived_at?->toISOString(),
            'skipped' => ! is_null($stop->skipped_at),
            'is_next_stop' => (bool) $stop->is_next_stop,
        ], __('api.driver.stop_updated'));
    }

    private function userOwnsTrip(User $user, Trip $trip): bool
    {
        if ($user->role === User::ROLE_DRIVER) {
            return $trip->driver_id === $user->id;
        }

        if ($user->role === User::ROLE_SUPERVISOR) {
            return $trip->supervisor_id === $user->id;
        }

        return false;
    }
}
