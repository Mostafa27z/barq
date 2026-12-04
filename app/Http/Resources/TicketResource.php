<?php

namespace App\Http\Resources;

use App\Services\BookingWindowService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_number' => $this->ticket_number,
            'leg_type' => $this->leg_type,
            'leg_label' => $this->leg_type === 'return'
                ? __('api.leg_labels.return')
                : __('api.leg_labels.outbound'),
            'trip_id' => $this->trip_id,
            'trip_code' => $this->trip?->trip_code,
            'from_city' => $this->whenLoaded('fromCity', fn () => new CityResource($this->fromCity)),
            'to_city' => $this->whenLoaded('toCity', fn () => new CityResource($this->toCity)),
            'passenger_name' => $this->passenger_name,
            'passenger_phone' => $this->passenger_phone,
            'seat_no' => $this->seat_no,
            'price' => (float) $this->price,
            'qr_token' => $this->qr_token,
            'boarding_status' => $this->boarding_status,
            'boarding_status_label' => $this->boardingStatusLabel(),
            'boarded_at' => $this->boarded_at?->toISOString(),
            'departure_at' => $this->trip?->departure_at?->toISOString(),
            'departure_time' => $this->trip?->departure_at ? BookingWindowService::formatLocalizedTime($this->trip->departure_at) : null,
            'departure_date_formatted' => $this->trip?->departure_at ? BookingWindowService::formatLocalizedDate($this->trip->departure_at) : null,
            'bus_name' => $this->trip?->bus?->name,
        ];
    }
}
