<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\AvailableDatesRequest;
use App\Http\Requests\V1\SearchTripsRequest;
use App\Http\Resources\CityResource;
use App\Http\Resources\StopItemResource;
use App\Http\Resources\TripResource;
use App\Models\Booking;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\City;
use App\Models\Trip;
use App\Services\BookingService;
use App\Services\BookingWindowService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TripApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly BookingWindowService $windowService,
        private readonly BookingService $bookingService,
    ) {}

    public function cities(): JsonResponse
    {
        $cities = City::active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return $this->successResponse([
            'cities' => CityResource::collection($cities),
        ], __('api.trips.cities_fetched'));
    }

    public function bookingDates(AvailableDatesRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $fromCityId = isset($validated['from_city_id']) ? (int) $validated['from_city_id'] : null;
        $toCityId = isset($validated['to_city_id']) ? (int) $validated['to_city_id'] : null;

        return $this->successResponse([
            'dates' => $this->windowService->getAllowedDates($fromCityId, $toCityId),
            'window_days' => 3,
        ], __('api.trips.booking_dates_fetched'));
    }

    public function search(SearchTripsRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $tripType = $validated['trip_type'] ?? Booking::TYPE_ONE_WAY;

        $result = $this->bookingService->searchTrips(
            (int) $validated['from_city_id'],
            (int) $validated['to_city_id'],
            $validated['date'],
            $tripType,
            $validated['return_date'] ?? null,
        );

        return $this->successResponse([
            'trip_type' => $result['trip_type'],
            'date' => $result['date'],
            'return_date' => $result['return_date'],
            'from_city' => new CityResource($result['from_city']),
            'to_city' => new CityResource($result['to_city']),
            'has_outbound' => $result['has_outbound'],
            'has_return' => $result['has_return'],
            'outbound_trips' => TripResource::collection($result['outbound_trips']),
            'return_trips' => TripResource::collection($result['return_trips']),
        ], __('api.trips.search_results'));
    }

    public function seats(Trip $trip): JsonResponse
    {
        $seatsData = $this->bookingService->getTripSeats($trip);

        return $this->successResponse($seatsData, __('api.trips.seats_fetched'));
    }

    public function stops(Trip $trip): JsonResponse
    {
        $stops = $trip->stops()->withCount('activeTickets')->get();

        return $this->successResponse([
            'trip_id' => $trip->id,
            'trip_code' => $trip->trip_code,
            'stops' => StopItemResource::collection($stops),
        ], __('api.trips.stops_fetched'));
    }

    public function routes(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $activeBusesCount = Bus::active()->count();

        $query = BusRoute::active()
            ->with(['fromCity', 'toCity']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('fromCity', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                    ->orWhereHas('toCity', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            });
        }

        $routes = $query->get()->map(fn (BusRoute $r) => [
            'id' => $r->id,
            'name' => "{$r->fromCity?->name} - {$r->toCity?->name}",
            'code' => "{$r->fromCity?->code}-{$r->toCity?->code}",
            'distance_km' => $r->distance_km,
            'duration_minutes' => $r->duration_minutes,
            'duration_formatted' => $r->formattedDuration(),
            'one_way_price' => (float) $r->one_way_price,
            'round_trip_discount' => (float) $r->round_trip_discount,
            'from_city' => $r->fromCity ? new CityResource($r->fromCity) : null,
            'to_city' => $r->toCity ? new CityResource($r->toCity) : null,
            'image_url' => null,
            'stops_count' => 2,
            'active_buses_count' => $activeBusesCount,
        ]);

        return $this->successResponse([
            'routes' => $routes,
        ], __('api.trips.routes_fetched'));
    }

    public function helpCenter(): JsonResponse
    {
        return $this->successResponse([
            'support_phone' => '+201000000000',
            'whatsapp' => '+201000000000',
            'faqs' => trans('api.help_center.faqs'),
        ], __('api.help_center.fetched'));
    }
}
