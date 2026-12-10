<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\AvailableDatesRequest;
use App\Http\Requests\V1\SearchTripsRequest;
use App\Http\Resources\CityResource;
use App\Http\Resources\StopItemResource;
use App\Http\Resources\TripResource;
use App\Models\Booking;
use App\Models\City;
use App\Models\Trip;
use App\Services\BookingService;
use App\Services\BookingWindowService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;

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
}
