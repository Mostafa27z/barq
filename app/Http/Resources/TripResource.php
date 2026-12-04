<?php

namespace App\Http\Resources;

use App\Services\BookingWindowService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $bookedCount = isset($this->active_tickets_count)
            ? (int) $this->active_tickets_count
            : $this->activeTickets()->count();
        $totalSeats = (int) ($this->bus?->total_seats ?? 0);
        $availableSeats = max(0, $totalSeats - $bookedCount);

        return [
            'id' => $this->id,
            'trip_code' => $this->trip_code,
            'from_city' => $this->whenLoaded('fromCity', fn () => new CityResource($this->fromCity)),
            'to_city' => $this->whenLoaded('toCity', fn () => new CityResource($this->toCity)),
            'bus' => $this->whenLoaded('bus', fn () => [
                'id' => $this->bus->id,
                'name' => $this->bus->name,
                'company_name' => $this->bus->company_name ?: __('api.email.brand_name'),
                'seat_class' => $this->bus->seat_class ?: 'Standard',
                'plate_number' => $this->bus->plate_number,
                'total_seats' => $this->bus->total_seats,
                'columns_layout' => $this->bus->columns_layout,
            ]),
            'departure_date' => $this->departure_date?->toDateString(),
            'departure_at' => $this->departure_at?->toISOString(),
            'departure_time' => $this->departure_at ? BookingWindowService::formatLocalizedTime($this->departure_at) : null,
            'departure_date_formatted' => $this->departure_at ? BookingWindowService::formatLocalizedDate($this->departure_at) : null,
            'arrival_at' => $this->arrival_at?->toISOString(),
            'arrival_time' => $this->arrival_at ? BookingWindowService::formatLocalizedTime($this->arrival_at) : null,
            'arrival_date_formatted' => $this->arrival_at ? BookingWindowService::formatLocalizedDate($this->arrival_at) : null,
            'duration_minutes' => $this->busRoute?->duration_minutes,
            'duration_formatted' => $this->busRoute?->formattedDuration(),
            'price' => (float) $this->price,
            'round_trip_discount' => (float) ($this->busRoute?->round_trip_discount ?? 0),
            'available_seats' => $availableSeats,
            'booked_seats_count' => $bookedCount,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'driver' => $this->whenLoaded('driver', fn () => $this->driver ? [
                'id' => $this->driver->id,
                'name' => $this->driver->name,
                'phone' => $this->driver->phone,
            ] : null),
            'supervisor' => $this->whenLoaded('supervisor', fn () => $this->supervisor ? [
                'id' => $this->supervisor->id,
                'name' => $this->supervisor->name,
                'phone' => $this->supervisor->phone,
            ] : null),
            'stops' => $this->whenLoaded('stops', fn () => StopItemResource::collection($this->stops)),
        ];
    }
}
