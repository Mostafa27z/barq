<?php

namespace App\Http\Resources;

use App\Models\BusRoute;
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
        $duration = $this->trip?->busRoute?->formattedDuration();
        if (! $duration && $this->trip?->departure_at && $this->trip?->arrival_at) {
            $duration = BusRoute::formatMinutes(
                (int) $this->trip->departure_at->diffInMinutes($this->trip->arrival_at)
            );
        }

        $departureTime = $this->trip?->departure_at
            ? BookingWindowService::formatLocalizedTime($this->trip->departure_at)
            : null;
        $arrivalTime = $this->trip?->arrival_at
            ? BookingWindowService::formatLocalizedTime($this->trip->arrival_at)
            : null;
        $departureDate = $this->trip?->departure_at
            ? BookingWindowService::formatLocalizedDate($this->trip->departure_at)
            : null;
        $arrivalDate = $this->trip?->arrival_at
            ? BookingWindowService::formatLocalizedDate($this->trip->arrival_at)
            : null;

        $tabStatus = 'ongoing';
        if ($this->boarding_status === 'cancelled' || is_null($this->is_active_seat)) {
            $tabStatus = 'cancelled';
        } elseif ($this->trip?->status === 'arrived') {
            $tabStatus = 'completed';
        }

        return [
            'id' => $this->id,
            'booking_reference' => $this->whenLoaded('booking', fn () => $this->booking?->booking_reference),
            'ticket_number' => $this->ticket_number,
            'status' => $tabStatus,
            'company_name' => $this->trip?->bus?->company_name ?: __('api.email.brand_name'),
            'seat_class' => $this->trip?->bus?->seat_class ?: 'Standard',
            'seat_number' => $this->seat_no,
            'seat_no' => $this->seat_no,
            'from_code' => $this->fromCity?->code,
            'from_city' => $this->fromCity?->name,
            'to_code' => $this->toCity?->code,
            'to_city' => $this->toCity?->name,
            'departure_time' => $departureTime,
            'arrival_time' => $arrivalTime,
            'departure_date' => $departureDate,
            'arrival_date' => $arrivalDate,
            'duration' => $duration,
            'leg_type' => $this->leg_type,
            'leg_label' => $this->leg_type === 'return'
                ? __('api.leg_labels.return')
                : __('api.leg_labels.outbound'),
            'trip_id' => $this->trip_id,
            'trip_code' => $this->trip?->trip_code,
            'boarding_stop_id' => $this->boarding_stop_id ? (string) $this->boarding_stop_id : null,
            'boarding_stop_title' => $this->boardingStop?->title,
            'passenger_name' => $this->passenger_name,
            'passenger_phone' => $this->passenger_phone,
            'price' => (float) $this->price,
            'qr_token' => $this->qr_token,
            'boarding_status' => $this->boarding_status,
            'boarding_status_label' => $this->boardingStatusLabel(),
            'boarded_at' => $this->boarded_at?->toISOString(),
            'departure_at' => $this->trip?->departure_at?->toISOString(),
            'arrival_at' => $this->trip?->arrival_at?->toISOString(),
            'bus_name' => $this->trip?->bus?->name,
            'trip' => $this->whenLoaded('trip', fn () => new TripResource($this->trip)),
        ];
    }
}
