<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_reference' => $this->booking_reference,
            'booking_source' => $this->booking_source,
            'passenger_name' => $this->passenger_name,
            'passenger_phone' => $this->passenger_phone,
            'trip_type' => $this->trip_type,
            'trip_type_label' => $this->tripTypeLabel(),
            'seats_count' => $this->seats_count,
            'subtotal' => (float) $this->subtotal,
            'discount_amount' => (float) $this->discount_amount,
            'total_amount' => (float) $this->total_amount,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'transaction_reference' => $this->transaction_reference,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'expires_at' => $this->expires_at?->toISOString(),
            'confirmed_by_id' => $this->confirmed_by_id,
            'confirmed_at' => $this->confirmed_at?->toISOString(),
            'cancelled_at' => $this->cancelled_at?->toISOString(),
            'cancel_reason' => $this->cancel_reason,
            'outbound_trip' => $this->whenLoaded('outboundTrip', fn () => new TripResource($this->outboundTrip)),
            'return_trip' => $this->whenLoaded('returnTrip', fn () => $this->returnTrip ? new TripResource($this->returnTrip) : null),
            'tickets' => $this->whenLoaded('tickets', fn () => TicketResource::collection($this->tickets)),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
